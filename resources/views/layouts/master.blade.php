<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width,initial-scale=1.0" />
    <meta name="app-base-path" content="{{ trim(request()->getBasePath(), '/') }}" />
    <link rel=icon href=/images/favicon.png>
    <link rel="stylesheet" href="/css/master.css">
    <link rel="stylesheet" href="/css/lite-purple.css">
    <link rel="stylesheet" href="/css/globals.css">

    <title>Inventra ERP</title>
  </head>

  <body class="text-left">
    <noscript>
      <strong>
        We're sorry but Inventra ERP doesn't work properly without JavaScript
        enabled. Please enable it to continue.</strong
      >
    </noscript>

    <!-- built files will be auto injected -->
    <div class="loading_wrap" id="loading_wrap">
      <div class="loader_logo">
      <img src="/images/logo.png" class="" alt="logo" />

      </div>

      <div class="loading"></div>
    </div>
    <div id="app">
    </div>

    @vite(['resources/src/main.js'])
  </body>
</html>
