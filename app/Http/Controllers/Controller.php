<?php

namespace App\Http\Controllers;

/**
 * Empty on purpose. How the API controllers do things:
 *
 * - A JSON body is validated by a form request in App\Http\Requests, extending
 *   JsonRequest; an upload, which is multipart, by a plain FormRequest. Both
 *   fail as a 400 with `errors` (App\Exceptions\ApiExceptions).
 * - A refusal that is not about the input's shape (a conflict, a lockout, a
 *   missing record the binding cannot see) is abort($status, $message).
 * - A list reads its page, limit, search and repeated ids through
 *   Concerns\Paginates.
 */
abstract class Controller {}
