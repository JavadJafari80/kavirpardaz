<?php

namespace Packages\Education\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;

class EducationAccessDeniedException extends HttpException
{
    public function __construct(string $message = 'مجوز دسترسی به این آموزش را ندارید.')
    {
        parent::__construct(403, $message);
    }
}
