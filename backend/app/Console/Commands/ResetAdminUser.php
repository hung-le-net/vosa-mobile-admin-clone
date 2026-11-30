<?php

namespace App\Console\Commands;

use App\Models\User;
use Hash;
use Illuminate\Console\Command;

class ResetAdminUser extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'admin_user:reset {password}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reset admin user password';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $password = $this->argument('password');
        $user = User::where('username', 'admin_user')->first();
        if ($user) {
            $user->password = Hash::make(md5($password));
            $user->save();
            $this->info('Admin user password has been reset');
        } else {
            User::create([
                'username' => 'admin_user',
                'password' => Hash::make(md5($password)),
            ]);
            $this->info('Admin user has been created');
        }
    }
}
