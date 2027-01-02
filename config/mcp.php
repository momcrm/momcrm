<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Redirect Domains
    |--------------------------------------------------------------------------
    |
    | Where an AI app may send people back to once they have connected it. Any
    | app can register itself, as MCP expects, so this takes every address and
    | the page that asks for permission shows which one it is.
    |
    */

    'redirect_domains' => ['*'],

    /*
    |--------------------------------------------------------------------------
    | Allowed Custom Schemes
    |--------------------------------------------------------------------------
    |
    | Apps on someone's computer that are opened by an address of their own
    | instead of a web address.
    |
    */

    'custom_schemes' => ['claude', 'cursor', 'vscode', 'vscode-insiders'],

];
