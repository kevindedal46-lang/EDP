<?php

function paymongoSecretKey(): string
{
    $key = getenv('PAYMONGO_SECRET_KEY');
    return is_string($key) ? trim($key) : '';
}
