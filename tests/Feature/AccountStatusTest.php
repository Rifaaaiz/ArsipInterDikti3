<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AccountStatusTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
        });
        Schema::create('pokjas', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->nullable();
        });
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('username')->unique();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('password');
            $table->unsignedBigInteger('role_id');
            $table->unsignedBigInteger('pokja_id')->nullable();
            $table->string('status')->default('active');
            $table->rememberToken();
            $table->timestamps();
        });

        DB::table('roles')->insert(['id' => 1, 'name' => 'Admin TU', 'slug' => 'admin_tu']);
    }

    private function makeUser(string $status): User
    {
        return User::create([
            'username' => 'akun-'.$status,
            'name' => 'Akun '.$status,
            'password' => Hash::make('rahasia-uji-123'),
            'role_id' => 1,
            'status' => $status,
        ]);
    }

    public function test_active_user_can_log_in(): void
    {
        $this->makeUser('active');

        $this->post('/login', ['username' => 'akun-active', 'password' => 'rahasia-uji-123'])
            ->assertRedirect(route('admin-tu.dashboard'));
        $this->assertAuthenticated();
    }

    public function test_inactive_user_cannot_log_in_and_gets_generic_message(): void
    {
        $this->makeUser('inactive');

        $this->from('/login')
            ->post('/login', ['username' => 'akun-inactive', 'password' => 'rahasia-uji-123'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['username' => 'Username atau password salah.']);
        $this->assertGuest();
    }

    public function test_session_ends_when_account_is_deactivated(): void
    {
        $user = $this->makeUser('active');
        $this->actingAs($user);
        $user->forceFill(['status' => 'inactive'])->save();

        $this->get('/admin-tu')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_page_parameter_is_limited_to_valid_range(): void
    {
        $cases = [
            '1' => 1, '0' => 1, '-1' => 1, 'abc' => 1, '1.5' => 1,
            '999999999' => 10000, '999999999999999999' => 10000, '99999999999999999999' => 1,
            '42' => 42,
        ];

        foreach ($cases as $input => $expected) {
            request()->query->set('page', $input);
            $this->assertSame($expected, Paginator::resolveCurrentPage(), "page={$input}");
        }

        request()->query->set('page', ['x']);
        $this->assertSame(1, Paginator::resolveCurrentPage());
    }
}
