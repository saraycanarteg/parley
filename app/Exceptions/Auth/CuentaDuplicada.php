<?php

namespace App\Exceptions\Auth;

use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/** 409: el correo o el nombre de usuario ya pertenecen a otra cuenta. */
class CuentaDuplicada extends ConflictHttpException {}
