<?php

namespace App\Facades;

use App\Mail\config;
use App\Models\Form;
use App\Models\User;
use App\Models\settings;
use Carbon\Carbon;
use App\Models\FormValue;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Models\UtilityModel;
use Pusher\Pusher;

use Spatie\GoogleCalendar\Event as GoogleEvent;

class Utility
{
    public function settings()
    {
        $data = DB::table('settings');
        $data = $data->get();
        $settings = [
            "date_format" => "M j,Y",
            "time_format" => "g:i A",
        ];
        foreach ($data as $row) {
            $settings[$row->key] = $row->value;
        }
        return $settings;
    }   
    
    public function creatorId()
    {
        if (Auth::user()->type == 'Admin') {
            return Auth::user()->id;
        } else {
            return Auth::user()->created_by;
        }
    }

    public function getChildreCategory($categories, $parentId = 0)
    {
        $tree = [];
        foreach ($categories as $category) {
            if ($category->parent_id == $parentId) {
                $children = $this->getChildreCategory($categories, $category->id);
                $tree[] = [
                    'id' => $category->id,
                    'name' => $category->name,
                    'children' => $children,
                    'parent' => $category->parent_id,
                ];
            }
        }
        return $tree;
    }

    public function buildCategoryTree($categories, $parentId = 0, $prefix = '')
    {
        $tree = [];
        foreach ($categories as $category) {
            if ($category->parent_id == $parentId) {
                $tree[] = [
                    'id' => $category->id,
                    'name' => $prefix . $category->name,
                    'parent_id' => $category->parent_id,
                ];
                $tree = array_merge($tree, $this->buildCategoryTree($categories, $category->id, $prefix . '&nbsp;&nbsp;&nbsp;&nbsp;'));
            }
        }
        return $tree;
    }

    public function company_setting($key, $user_id = null)
    {
        if ($key) {
            $company_settings = getCompanyAllSettings($user_id);
            $setting = null;
            if (!empty($company_settings)) {
                $setting = (array_key_exists($key, $company_settings)) ? $company_settings[$key] : null;
            }
            return $setting;
        }
    }

    public function getCompanyAllSettings($userId = null)
    {
        if (!empty($userId)) {
            $user = User::find($userId);
        } elseif (Auth::check()) {
            $user = auth()->user();
        } else {
            $user = User::find(1);
        }

        // For Other roles Such as Agent
        if (Auth::check() && Auth::user()->parent == 1) {
            $user = User::find(id: Auth::user()->parent == 1);
        }


        if (!empty($user)) {
            $key = 'company_settings_' . $user->id;
            return Cache::rememberForever($key, function () use ($user) {
                $settings = [];
                $settings = Settings::pluck('value', 'key')->toArray();
                return $settings;
            });
        }
        return [];
    }

    public function generateUniqueSlug($name, $model, $field = 'slug')
    {
        $slug = Str::slug($name);
        $originalSlug = $slug;
        $count = 1;
        while ($model->where($field, $slug)->exists()) {
            $slug = $originalSlug . '-' . $count;
            $count++;
        }
        return $slug;
    }

    public function sendTicketEmail($templateName, $companySettings, $ticket, $request, &$error_msg)
    {
        if (!isset($companySettings[$templateName]) || $companySettings[$templateName] != 1) {
            return;
        }
        $ticketNumber = $ticket->ticket_id;
        $uArr = [
            'ticket_name' => $ticket->name,
            'ticket_id' => $ticketNumber,
            'ticket_url' => '#',
            'originalTicketId' => $ticket->id,
        ];
        switch ($templateName) {
            case 'Enviar correo al Agente':
                $agent = User::where('id', $ticket->is_assign)->first();
                if (!$agent)
                    return;
                $uArr['email'] = $request->email;
                $recipientEmail = $agent->email;
                break;
            case 'Enviar correo al Usuario':
                $uArr['email'] = $request->email;
                $recipientEmail = $request->email;
                break;
            case 'Enviar correo al Admin':
                $agent = User::where('id', $ticket->is_assign)->first();
                $admin = User::where('type', 'Admin')->where('created_by', 0)->first();
                if (!$admin)
                    return;
                $uArr['customer_email'] = $request->email;
                $uArr['agent_email'] = isset($agent->email) ? $agent->email : '---';
                $recipientEmail = $admin->email;
                break;
            case 'Responder correo al Usuario':
                unset($uArr['ticket_url']);
                $uArr['ticket_description'] = $request->reply_description;
                $recipientEmail = $ticket->email;
                break;
            case 'Responder correo al Agente':
                $agent = User::where('id', $ticket->is_assign)->first();
                if (!$agent)
                    return;
                unset($uArr['ticket_url']);
                $uArr['ticket_description'] = $request->reply_description;
                $recipientEmail = $agent->email;
                break;
            case 'Responder correo al Admin':
                $agent = User::where('id', $ticket->is_assign)->first();
                $admin = User::where('type', 'Admin')->where('created_by', 0)->first();
                if (!$admin)
                    return;
                $uArr['customer_email'] = $ticket->email;
                $uArr['agent_email'] = isset($agent->email) ? $agent->email : '---';
                $uArr['ticket_description'] = $request->reply_description;
                $recipientEmail = $admin->email;
                break;
            case 'Ticket Cerrado':
                $uArr['customer_email'] = $request->email;
                $recipientEmail = $request->email;
                break;
            default:
                return;
        }

        $response = UtilityModel::sendEmailTemplate($templateName, [$recipientEmail], $uArr);
        if ((isset($response) && isset($response['is_success'])) && $response['is_success'] == false) {
            $error_msg = $response['error'];
        }
    }

    public function manageCreateTicketPusher($ticket)
    {
        $settings = $this->getCompanyAllSettings();
        if (
            isset($settings['pusher_key'], $settings['pusher_cluster'], $settings['pusher_id'], $settings['pusher_secret']) &&
            !empty($settings['pusher_key']) &&
            !empty($settings['pusher_cluster']) &&
            !empty($settings['pusher_id']) &&
            !empty($settings['pusher_secret'])
        ) {
            $options = array(
                'cluster' => $settings['pusher_cluster'],
                'useTLS' => true,
            );

            $pusher = new Pusher(
                $settings['pusher_key'],
                $settings['pusher_secret'],
                $settings['pusher_id'],
                $options
            );

            $data = [
                'id' => $ticket->id,
                'tikcet_id' => $ticket->ticket_id,
                'name' => $ticket->name,
                'dni' => $ticket->dni,
                'color' => $ticket->getStatus ? $ticket->getStatus->color : '#888888',
                'subject' => $ticket->subject,
                'status' => $ticket->status,
                'created_at' => $ticket->created_at->diffForHumans(),
                'latestMessage' => $ticket->latestMessages($ticket->id),
                'unreadMessge' => $ticket->unreadMessge($ticket->id)->count(),
                'type' => $ticket->type,

            ];

            $channel = "new-ticket-1";
            $event = "new-ticket-event-1";
            $pusher->trigger($channel, $event, $data);
        }
    }


    public function manageAdminToFrontPusher($conversion, $ticket)
    {
        $settings = $this->getCompanyAllSettings();
        // **Pusher Notifications**
        if (
            isset($settings['pusher_key'], $settings['pusher_cluster'], $settings['pusher_id'], $settings['pusher_secret']) &&
            !empty($settings['pusher_key']) &&
            !empty($settings['pusher_cluster']) &&
            !empty($settings['pusher_id']) &&
            !empty($settings['pusher_secret'])
        ) {

            $options = [
                'cluster' => $settings['pusher_cluster'],
                'useTLS' => true,
            ];

            $pusher = new Pusher(
                $settings['pusher_key'],
                $settings['pusher_secret'],
                $settings['pusher_id'],
                $options
            );

            $data = [
                'converstation' => $conversion,
                'replyByRole' => $conversion->replyBy()->type,
                'id' => $conversion->id,
                'ticket_id' => $conversion->ticket_id,
                'ticket_number' => $ticket->ticket_id,
                'new_message' => $conversion->description ?? '',
                'sender_name' => $conversion->replyBy()->name,
                'attachments' => json_decode($conversion->attachments),
                'timestamp' => \Carbon\Carbon::parse($conversion->created_at)->format('l h:ia'),
                'baseUrl' => env('APP_URL'),
            ];
            $channel = "ticket-reply-send-$ticket->ticket_id";
            $event = "ticket-reply-send-event-$ticket->ticket_id";
            if (strlen(json_encode($data)) > 10240) {
                Log::warning('Pusher payload too large for ticket: ' . $ticket->ticket_id);
            } else {
                $pusher->trigger($channel, $event, $data);
            }
        }
    }
    
    function manageFrontToAdminPusher($conversion,$ticket)
    {
        $settings = $this->getCompanyAllSettings();
        // pusher
        if (
            isset($settings['pusher_key'], $settings['pusher_cluster'], $settings['pusher_id'], $settings['pusher_secret']) &&
            !empty($settings['pusher_key']) &&
            !empty($settings['pusher_cluster']) &&
            !empty($settings['pusher_id']) &&
            !empty($settings['pusher_secret'])
        ) {
            $options = array(
                'cluster' => $settings['pusher_cluster'],
                'useTLS' => true,
            );

            $pusher = new Pusher(
                $settings['pusher_key'],
                $settings['pusher_secret'],
                $settings['pusher_id'],
                $options
            );

            $data = [
                'id' => $conversion->id,
                'tikcet_id' => $conversion->ticket_id,
                'ticket_unique_id' => $ticket->id,
                'new_message' => $conversion->description ?? '',
                'timestamp' => \Carbon\Carbon::parse($conversion->created_at)->format('l h:ia'),
                'sender_name' => $conversion->replyBy()->name,
                'attachments' => json_decode($conversion->attachments),
                'baseUrl' => env('APP_URL'),
                'latestMessage' => $ticket->latestMessages($ticket->id),
                'unreadMessge' => $ticket->unreadMessge($ticket->id)->count(),
            ];
            if ($ticket->is_assign == null) {
                $channel = "ticket-reply-$ticket->created_by";
                $event = "ticket-reply-event-$ticket->created_by";
            } else {
                $channel = "ticket-reply-$ticket->is_assign";
                $event = "ticket-reply-event-$ticket->is_assign";
            }
            $pusher->trigger($channel, $event, $data);
        }
    }

    public function multipleFileUpload($request, $key_name, $fileNameToStore, $path, $custom_validation = [])
    {
        try {
            $storage_settings = $this->getCompanyAllSettings();

                
                $max_size = '2048'; // Default max size 2MB
                $mimes = 'jpeg,jpg,png,svg,zip,txt,gif,docx';
                $file = $request;

                $extension = strtolower($file->getClientOriginalExtension());
                $allowed_extensions = explode(',', $mimes);
                if (empty($extension) || !in_array($extension, $allowed_extensions)) {
                    return [
                        'flag' => 0,
                        'msg' => 'The ' . $key_name . ' must be a file of type: ' . implode(', ', $allowed_extensions) . '.',
                    ];
                }

                $key_validation = $key_name . '*';

                if (count($custom_validation) > 0) {
                    $validation = $custom_validation;
                } else {
                    $validation = [
                        'mimes:' . $mimes,
                        'max:' . $max_size,
                    ];
                }
                $validator = Validator::make(array($key_name => $request), [
                    $key_validation => $validation
                ]);
                if ($validator->fails()) {
                    $res = [
                        'flag' => 0,
                        'msg' => $validator->messages()->first(),
                    ];
                    return $res;
                } else {

                    $name = $fileNameToStore;

                    $save = Storage::disk('local')->putFileAs(
                        $path,
                        $file,
                        $name
                    );

                    $url = 'storage/app/' . $save;
                    
                    $res = [
                        'flag' => 1,
                        'msg' => 'success',
                        'url' => $url
                    ];
                    return $res;
                }
        } catch (\Exception $e) {
            $res = [
                'flag' => 0,
                'msg' => $e->getMessage(),
            ];
            return $res;
        }
    }

    public function checkFile($path)
    {
        if (!empty($path)) {
            return file_exists(base_path($path));
        } else {
            return 0;
        }
    }

    public function getFile($path)
    {
        return asset($path);
    }

    public function date_format($date)
    {
        return Carbon::parse($date)->format($this->getsettings('date_format'));
    }

    public function time_format($time)
    {
        return Carbon::parse($time)->format($this->getsettings('time_format'));
    }

    public function date_time_format($date)
    {
        return Carbon::parse($date)->format($this->getsettings('date_format') . ' ' . $this->getsettings('time_format'));
    }

    public function setEnvironmentValue(array $values)
    {
        $envFile = app()->environmentFilePath();
        $str     = file_get_contents($envFile);

        if (count($values) > 0) {
            foreach ($values as $envKey => $envValue) {
                $keyPosition = strpos($str, "{$envKey}=");
                if ($keyPosition === false) {
                    $str .= "{$envKey}='{$envValue}'\n";
                } else {
                    $endOfLinePosition = strpos($str, "\n", $keyPosition);
                    if ($endOfLinePosition === false) {
                        $endOfLinePosition = strlen($str);
                    }
                    $oldLine = substr($str, $keyPosition, $endOfLinePosition - $keyPosition);
                    $currentValue = trim(explode('=', $oldLine)[1], "'");


                    if ($currentValue !== $envValue) {
                        $str = str_replace($oldLine, "{$envKey}='{$envValue}'", $str);
                    }
                }
            }
        }

        if (substr($str, -1) !== "\n") {
            $str .= "\n";
        }

        if (file_put_contents($envFile, $str) === false) {
            return false;
        }
        return true;
    }

    public function getActiveLanguage()
    {
        $lang = Cookie::get('lang');
        if ($lang) {
            return $lang;
        } else {
            return Self::getValByName('default_language');
        }
    }

    public function keysettings($key = '', $form_user_id = '')
    {
        $val = '';
        $setting = settings::select('value');
        $set =  $setting->where('key', $key)->first();
        if (!empty($set->value)) {
            $val = $set->value;
        }
        return $val;
    }

    public static function GetCacheSize()
    {
        $file_size = 0;
        foreach (File::allFiles(storage_path('/framework')) as $file) {
            $file_size += $file->getSize();
        }
        $file_size = number_format($file_size / 1000000, 4);
        return $file_size;
    }

    public static function get_device_type($user_agent)
    {
        $mobile_regex = '/(?:phone|windows\s+phone|ipod|blackberry|(?:android|bb\d+|meego|silk|googlebot) .+? mobile|palm|windows\s+ce|opera mini|avantgo|mobilesafari|docomo)/i';
        $tablet_regex = '/(?:ipad|playbook|(?:android|bb\d+|meego|silk)(?! .+? mobile))/i';
        if (preg_match_all($mobile_regex, $user_agent)) {
            return 'mobile';
        } else {
            if (preg_match_all($tablet_regex, $user_agent)) {
                return 'tablet';
            } else {
                return 'desktop';
            }
        }
    }

    public function getValByName($key)
    {
        $setting = $this->settings();
        if (!isset($setting[$key]) || empty($setting[$key])) {
            $setting[$key] = '';
        }
        return $setting[$key];
    }

    public function languages()
    {
        $dir     = base_path() . '/resources/lang/';
        $glob    = glob($dir . "*", GLOB_ONLYDIR);
        $arrLang = array_map(
            function ($value) use ($dir) {
                return str_replace($dir, '', $value);
            },
            $glob
        );
        $arrLang = array_map(
            function ($value) use ($dir) {
                return preg_replace('/[0-9]+/', '', $value);
            },
            $arrLang
        );
        $arrLang = array_filter($arrLang);
        return $arrLang;
    }

    public static function delete_directory($dir)
    {
        if (!file_exists($dir)) {
            return true;
        }
        if (!is_dir($dir)) {
            return unlink($dir);
        }
        foreach (scandir($dir) as $item) {
            if ($item == '.' || $item == '..') {
                continue;
            }
            if (!self::delete_directory($dir . DIRECTORY_SEPARATOR . $item)) {
                return false;
            }
        }
        return rmdir($dir);
    }

    public function getpath($name)
    {
        $src = $name ? Storage::url($name) : Storage::url('logo/app-logo.png');
        return $src;
    }

    public function getsettings($value = '')
    {
        $val = '';
        $setting = settings::select('value');
        $set =  $setting->where('key', $value)->first();
        if (!empty($set->value)) {
            $val = $set->value;
        }
        return $val;
    }


    public function getformpaymenttypes()
    {
        $payment_type = [];
        $payment_type[''] = 'Select payment';
        if (Self::getsettings('stripesetting') == 'on') {
            $payment_type['stripe'] = 'Stripe';
        }
        if (Self::getsettings('paypalsetting') == 'on') {
            $payment_type['paypal'] = 'Paypal';
        }
        if (Self::getsettings('razorpaysetting') == 'on') {
            $payment_type['razorpay'] = 'Razorpay';
        }
        if (Self::getsettings('paytmsetting') == 'on') {
            $payment_type['paytm'] = 'Paytm';
        }
        if (Self::getsettings('flutterwavesetting') == 'on') {
            $payment_type['flutterwave'] = 'Flutterwave';
        }
        if (Self::getsettings('paystacksetting') == 'on') {
            $payment_type['paystack'] = 'Paystack';
        }
        if (Self::getsettings('coingatesetting') == 'on') {
            $payment_type['coingate'] = 'Coingate';
        }
        if (Self::getsettings('mercadosetting') == 'on') {
            $payment_type['mercado'] = 'Mercado';
        }
        return $payment_type;
    }


    public function WidgetChartData($form_id)
    {
        $chartArray  = [];
        $form_values = FormValue::select('forms.json as form_json', 'form_values.*')->where('form_id', $form_id)->join('forms', 'forms.id', '=', 'form_values.form_id');
        $form_values = $form_values->get();
        foreach ($form_values as $form_value) {
            $array1 = json_decode($form_value->form_json);
            foreach ($array1 as $rows1) {
                foreach ($rows1 as $row_key1 => $row1) {
                    if (property_exists($row1, 'name')) {
                        if (!isset($chartArray[$row1->name])) {
                            $options = [];
                            if ($row1->type == 'radio-group' || $row1->type == 'select' || $row1->type == 'checkbox-group') {
                                foreach ($row1->values as $value) {
                                    $options[$value->label] = 0;
                                }
                                if (isset($row1->value)) {
                                    $options['other'] = 0;
                                }
                            } elseif ($row1->type == 'starRating') {
                                $options = [
                                    '0' => 0,
                                    '0.5' => 0,
                                    '1' => 0,
                                    '1.5' => 0,
                                    '2' => 0,
                                    '2.5' => 0,
                                    '3' => 0,
                                    '3.5' => 0,
                                    '4' => 0,
                                    '4.5' => 0,
                                    '5' => 0,
                                ];
                            } elseif ($row1->type == 'date') {
                                $options = [];
                            } else {
                                $row1->chart_type = '';
                                $row1->label = '';
                            }
                            $tmp = [
                                'name' => $row1->name,
                                'label' => $row1->label,
                                'options' => $options,
                                'chart_type' => $row1->chart_type
                            ];
                            $chartArray[$row1->name] = $tmp;
                        }
                    }
                }
            }
            $array = json_decode($form_value->json);
            foreach ($array as $rows) {
                foreach ($rows as $row_key => $row) {
                    if ($row->type == 'radio-group' || $row->type == 'select' || $row->type == 'checkbox-group'   || $row->type == 'starRating' || $row->type == 'date' || $row->type == 'number') {
                        if (!isset($chartArray[$row->name])) {
                            $options = [];
                            if ($row->type == 'radio-group' || $row->type == 'select' || $row->type == 'checkbox-group') {

                                foreach ($row->values as $value) {
                                    $options[$value->label] = 0;
                                }
                                if (isset($row->value)) {
                                    $options['other'] = 0;
                                }
                                if (isset($row->other)) {
                                    $options['other'] = 0;
                                }
                            } elseif ($row->type == 'starRating') {
                                $options = [
                                    '0' => 0,
                                    '0.5' => 0,
                                    '1' => 0,
                                    '1.5' => 0,
                                    '2' => 0,
                                    '2.5' => 0,
                                    '3' => 0,
                                    '3.5' => 0,
                                    '4' => 0,
                                    '4.5' => 0,
                                    '5' => 0,
                                ];
                            } elseif ($row->type == 'date') {
                                $options = [];
                            } else {
                                $row->chart_type = '';
                                $row->label = '';
                            }
                            $tmp = [
                                'name' => $row->name,
                                'label' => $row->label,
                                'options' => $options,
                                'chart_type' => $chartArray
                            ];
                            $chartArray[$row->name] = $tmp;
                        }
                        if ($row->type == 'radio-group' || $row->type == 'select' || $row->type == 'checkbox-group') {
                            foreach ($row->values as $value) {
                                if (isset($value->selected)) {
                                    if (isset($chartArray[$row->name]['options'][$value->label])) {
                                        $chartArray[$row->name]['options'][$value->label]++;
                                    }
                                }
                            }
                            if (isset($row->value)) {
                                if (!isset($chartArray[$row->name]['options']['other'])) {
                                    $chartArray[$row->name]['options']['other'] = 0;
                                }
                                $chartArray[$row->name]['options']['other']++;
                            }
                        }
                        if ($row->type == 'starRating') {
                            if (isset($chartArray[$row->name]['options'][$row->value])) {
                                $chartArray[$row->name]['options'][$row->value]++;
                            }
                        }
                        if ($row->type == 'date') {
                            if (!isset($chartArray[$row->name]['options'][$row->value])) {
                                $chartArray[$row->name]['options'][$row->value] = 0;
                            }
                            $chartArray[$row->name]['options'][$row->value]++;
                        }
                    }
                }
            }
        }
        return $chartArray;
    }



    //start Google Calendar
    public static function colorCodeData($type)
    {
        if ($type == 'event') {
            return 1;
        } elseif ($type == 'zoom_meeting') {
            return 2;
        } elseif ($type == 'task') {
            return 3;
        } elseif ($type == 'appointment') {
            return 11;
        } elseif ($type == 'rotas') {
            return 3;
        } elseif ($type == 'holiday') {
            return 4;
        } elseif ($type == 'call') {
            return 10;
        } elseif ($type == 'meeting') {
            return 5;
        } elseif ($type == 'leave') {
            return 6;
        } elseif ($type == 'work_order') {
            return 7;
        } elseif ($type == 'lead') {
            return 7;
        } elseif ($type == 'deal') {
            return 8;
        } elseif ($type == 'interview_schedule') {
            return 9;
        } else {
            return 11;
        }
    }

    public static $colorCode = [
        1 => 'event-warning',
        2 => 'event-secondary',
        3 => 'event-info',
        4 => 'event-warning',
        5 => 'event-danger',
        6 => 'event-dark',
        7 => 'event-black',
        8 => 'event-info',
        9 => 'event-dark',
        10 => 'event-success',
        11 => 'event-warning',

    ];

    public function dataChart($form_id)
    {
        $chartArray = [];
        $form_values = FormValue::select('forms.json as form_json', 'form_values.*')->join('forms', 'forms.id', '=', 'form_values.form_id')->where('form_id', $form_id)
        ->when(!\Auth::user()->can('access-all-submitted-form'), function($query) {
            return $query->where('user_id', \Auth::user()->id);
        })
        ->get();
        foreach ($form_values as $form_value) {
            $array1 = json_decode($form_value->form_json);
            if (isset($array1)) {
                foreach ($array1 as $rows1) {
                    foreach ($rows1 as $row_key1 => $row1) {
                        if (isset($row1->is_enable_chart) && $row1->is_enable_chart) {
                            if (!isset($chartArray[$row1->name])) {
                                $options = [];
                                if ($row1->type == 'radio-group' || $row1->type == 'select' || $row1->type == 'checkbox-group') {
                                    foreach ($row1->values as $value) {
                                        $options[$value->label] = 0;
                                    }
                                    if (isset($row1->value)) {
                                        $options['other'] = 0;
                                    }
                                } elseif ($row1->type == 'starRating') {
                                    $options = [
                                        '0' => 0,
                                        '0.5' => 0,
                                        '1' => 0,
                                        '1.5' => 0,
                                        '2' => 0,
                                        '2.5' => 0,
                                        '3' => 0,
                                        '3.5' => 0,
                                        '4' => 0,
                                        '4.5' => 0,
                                        '5' => 0,
                                    ];
                                } elseif ($row1->type == 'date' || $row1->type == 'number') {
                                    $options = [];
                                }
                                if (isset($row1->is_enable_chart)) {
                                    $tmp = [
                                        'name' => $row1->name,
                                        'label' => $row1->label,
                                        'options' => $options,
                                        'is_enable_chart' => (property_exists($row1, 'is_enable_chart')) ? $row1->is_enable_chart : false,
                                        'chart_type' => $row1->chart_type
                                    ];
                                    $chartArray[$row1->name] = $tmp;
                                } else {
                                    $tmp = [
                                        'name' => $row1->name,
                                        'label' => $row1->label,
                                        'options' => $options,
                                        'chart_type' => $chartArray
                                    ];
                                    $chartArray[$row1->name] = $tmp;
                                }
                            }
                        }
                    }
                }
            }
            $array = json_decode($form_value->json);
            foreach ($array as $rows) {
                foreach ($rows as $row_key => $row) {
                    if ($row->type == 'radio-group' || $row->type == 'select' || $row->type == 'checkbox-group'   || $row->type == 'starRating' || $row->type == 'date' || $row->type == 'number') {
                        if (!isset($chartArray[$row->name])) {
                            $options = [];
                            if ($row->type == 'radio-group' || $row->type == 'select' || $row->type == 'checkbox-group') {
                                foreach ($row->values as $value) {
                                    $options[$value->label] = 0;
                                }
                                if (isset($row->value)) {
                                    $options['other'] = 0;
                                }
                                if (isset($row->other)) {
                                    $options['other'] = 0;
                                }
                            } elseif ($row->type == 'starRating') {
                                $options = [
                                    '0' => 0,
                                    '0.5' => 0,
                                    '1' => 0,
                                    '1.5' => 0,
                                    '2' => 0,
                                    '2.5' => 0,
                                    '3' => 0,
                                    '3.5' => 0,
                                    '4' => 0,
                                    '4.5' => 0,
                                    '5' => 0,
                                ];
                            } elseif ($row->type == 'date' || $row->type == 'number') {
                                $options = [];
                            }
                            if (isset($row->is_enable_chart)) {
                                $tmp = [
                                    'name' => $row->name,
                                    'label' => $row->label,
                                    'options' => $options,
                                    'is_enable_chart' => (property_exists($row, 'is_enable_chart')) ? $row->is_enable_chart : false,
                                    'chart_type' => $chartArray
                                ];
                                $chartArray[$row->name] = $tmp;
                            } else {
                                $tmp = [
                                    'name' => $row->name,
                                    'label' => $row->label,
                                    'options' => $options,
                                    'chart_type' => $chartArray
                                ];
                                $chartArray[$row->name] = $tmp;
                            }
                        }
                        if ($row->type == 'radio-group' || $row->type == 'select' || $row->type == 'checkbox-group') {
                            foreach ($row->values as $value) {
                                if (isset($value->selected)) {
                                    $key = $row->name;
                                    $option = $value->label;
                                    if (!isset($chartArray[$key])) {
                                        $chartArray[$key] = ['options' => []];
                                    }
                                    if (!isset($chartArray[$key]['options'][$option])) {
                                        $chartArray[$key]['options'][$option] = 1;
                                    } else {
                                        $chartArray[$key]['options'][$option]++;
                                    }
                                }
                            }
                        }
                        if ($row->type == 'starRating') {
                            $chartArray[$row->name]['options'][$row->value]++;
                        }
                        if ($row->type == 'date' ||  $row->type == 'number') {
                            if (!isset($chartArray[$row->name]['options'][$row->value])) {
                                $chartArray[$row->name]['options'][$row->value] = 0;
                            }
                            $chartArray[$row->name]['options'][$row->value]++;
                        }
                    }
                }
            }
        }
        return $chartArray;
    }

    public function updateSettings($input)
    {
        foreach ($input as $key => $value) {
            settings::updateOrCreate(
                ['key' => $key],
                ['value' => $value]
            );
        }
    }
}
