<?php

function googleClientId(): string
{
    $clientId = getenv('GOOGLE_CLIENT_ID');

    return is_string($clientId) && trim($clientId) !== ''
        ? trim($clientId)
        : '146009997116-n526rer28l9m1lhh2m2v0dbk1a66t9qk.apps.googleusercontent.com';
}