<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountCustomizationTest extends TestCase
{
    use RefreshDatabase;

    private const TINY_PNG_B64 = 'iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAIAAAD91JpzAAAAFklEQVQI12P8//8/AwMDEwMDAwMDAwAkBgMBvR7jugAAAABJRU5ErkJggg==';

    public function test_missing_avatar_file_falls_back_to_user_initials(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['avatar_path' => 'avatars/missing.webp']);

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee($user->initials())
            ->assertDontSee('avatars/missing.webp');
    }

    public function test_user_can_customize_profile_avatar_and_password(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['password' => Hash::make('oldpassword')]);

        $this->actingAs($user)
            ->put(route('account.profile'), [
                'name' => 'Cichan Updated',
                'email' => $user->email,
                'phone' => '081900112233',
                'address' => 'Jl. Manga Ink No. 77',
                'city' => 'Surabaya',
                'postal_code' => '60111',
                'bio' => 'Collecting cyberdecks',
                'ink_accent' => 'cyan',
                'comic_frame' => 'halftone',
            ])
            ->assertRedirect();

        $user->refresh();
        $this->assertSame('Cichan Updated', $user->name);
        $this->assertSame('cyan', $user->ink_accent);
        $this->assertSame('halftone', $user->comic_frame);

        $avatar = UploadedFile::fake()->createWithContent('avatar.png', base64_decode(self::TINY_PNG_B64));
        $this->actingAs($user)
            ->post(route('account.avatar'), ['avatar' => $avatar])
            ->assertRedirect();

        $user->refresh();
        $this->assertNotNull($user->avatar_path);
        Storage::disk('public')->assertExists($user->avatar_path);
        $this->assertNotFalse(getimagesize(Storage::disk('public')->path($user->avatar_path)));

        $this->actingAs($user)
            ->put(route('account.password'), [
                'current_password' => 'oldpassword',
                'password' => 'newsecret123',
                'password_confirmation' => 'newsecret123',
            ])
            ->assertRedirect();

        $this->assertTrue(Hash::check('newsecret123', $user->fresh()->password));
    }
}
