<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Auth Language Lines
    |--------------------------------------------------------------------------
    |
    | The following lines of language contain auth translations.
    |
    */

    'invalid_roles'                 => 'You do not have permission to access this page', // User does not have the right roles
    'invalid_permissions'           => 'You do not have permission to access this page', // User does not have the right permissions
    'necessary_roles'               => 'Necessary roles are :roles',
    'necessary_permissions'         => 'Necessary permissions are :permissions',
    'register'         => [
        'title'         => 'Register',
        'card_title'    => 'Create an account',
        'btn'           => 'Create an account',
        'question'      => 'Already have an account?',
        'question_link' => 'Login here',
    ],
    'login'            => [
        'title'          => 'Login',
        'card_title'     => 'Sign in to your account',
        'btn'            => 'Sign in',
        'question'       => 'Don’t have an account yet?',
        'question_link'  => 'Sign up',
        'password_reset' => 'Forgot password?',
    ],
    'forgot_password'  => [
        'title'      => 'Forgot password',
        'card_title' => 'Forgot your password?',
        'card_text'  => 'Don\'t fret! Just type in your email and we will send you a code to reset your password!',
        'btn'        => 'Send reset link',
    ],
    'reset_password'   => [
        'title'      => 'Reset password',
        'card_title' => 'Set your new password',
        'btn'        => 'Reset password',
    ],
    'confirm_password' => [
        'title'      => 'Confirm password',
        'card_title' => 'Confirm your password',
        'card_text'  => 'This is a secure area of the application. Please confirm your password before continuing.',
        'btn'        => 'Confirm',
    ],

];
