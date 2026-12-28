<?php

namespace App\Enums;

enum MessageKind: string
{
    case Text = 'text';

    /** The author chose to show their phone number to the other person. */
    case Phone = 'phone';
}
