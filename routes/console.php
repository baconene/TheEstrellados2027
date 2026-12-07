<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

Artisan::command('wedding:host {email} {name}', function () {
    $data = ['email' => $this->argument('email'), 'name' => $this->argument('name'),
        'password' => $this->secret('Choose a password (at least 12 characters)')];
    $validator = Validator::make($data, ['email' => 'required|email|max:254|unique:users,email',
        'name' => 'required|string|max:150', 'password' => 'required|string|min:12|max:72']);
    if ($validator->fails()) {
        $this->error($validator->errors()->first());
        return 1;
    }
    User::create($validator->validated());
    $this->info('Host account created. Sign in at /hosts.');
})->purpose('Create a private wedding host account');
