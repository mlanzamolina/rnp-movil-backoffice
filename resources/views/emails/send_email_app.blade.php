<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<meta name="color-scheme" content="light">
<meta name="supported-color-schemes" content="light">
<link rel="stylesheet" href="{{ asset('assets/modules/fontawesome/css/all.min.css') }}">
</head>
<body>
<style>html,body { padding: 0; margin:0; }</style>
<div style="font-family:Poppins,Helvetica,sans-serif; line-height: 1.5; font-weight: normal; font-size: 15px; color: #2F3044; min-height: 100%; margin:0; padding:0; width:100%; background-color:#edf2f7">
    <table align="center" border="0" cellpadding="0" cellspacing="0" width="100%" style="border-collapse:collapse;margin:0 auto; padding:0; max-width:600px">
        <tbody>
        <tr>
            <td align="center" valign="center" style="text-align:center; padding: 40px">
                <a href="#" rel="noopener" target="_blank">
                    <img src="{{ Utility::getsettings('app_logo') ? Storage::url('app-logo/app-logo.png') : Storage::url('app-logo/78x78.png') }}" class="app-logo" width="50%" />
                </a><br>
                <h1 align="center" valign="center" style="text-align:center;">REGISTRO NACIONAL DE LAS PERSONAS</h1>
            </td>
        </tr>
        <tr>
            <td align="left" valign="center">
                <div style="text-align:left; margin: 0 0px; padding: 0px; background-color:#ffffff; border-radius: 6px">
                    <!--begin:Email content-->
                    {!! $emailValue !!}
                    <!--end:Email content-->
                    <!--<br>-->
                    <!--<strong>Atentamente,</strong><br>-->
                    <!--El equipo de {{ config('app.name') }}<br>-->
                </div>
            </td>
        <tr>
            <td align="center" valign="center" style="font-size: 13px; text-align:center;padding: 20px; color: #7e8299;font-weight: 500">
                <p style="margin: auto">

                    <div>
                        © {{ date('Y') }} • {{ config('app.name') }} • All right reserved.
                    </div>
                </p>
            </td>
        </tr>
        </tbody>
    </table>
</div>
</body>
</html>
