<?php

namespace Thinker\JobModule\Enums;

enum DuplicatePolicy: string
{
    case Allow = 'allow';
    case Warn = 'warn';
    case Block = 'block';
}
