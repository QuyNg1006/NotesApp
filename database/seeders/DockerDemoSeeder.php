<?php
namespace Database\Seeders;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
class DockerDemoSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['test@example.com'=>'User A','userb@example.com'=>'User B','userc@example.com'=>'User C'] as $email=>$name) {
            $user = User::firstOrCreate(['email'=>$email], ['name'=>$name,'password'=>Hash::make('Test123456')]);
            $user->markEmailAsVerified();
        }
    }
}
