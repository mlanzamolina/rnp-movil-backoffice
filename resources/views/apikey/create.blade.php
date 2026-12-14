{!! html()->form('POST', route('apikey.store'))->attribute('data-validate')->open() !!}
@include('apikey._form')
{!! html()->form()->close() !!}
