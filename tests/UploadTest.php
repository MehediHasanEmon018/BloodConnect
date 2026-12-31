<?php
/** Requirement 3: uploads go to disk (resized/compressed), only the path is stored. */
final class UploadTest extends BcTestCase
{
    public function testLargeImageIsResizedToJpegOnDisk(): void
    {
        [$ok, $path] = bc_store_image($this->pngBytes(2000, 1000), 'avatars');
        $this->assertTrue($ok, (string)$path);
        $this->assertMatchesRegularExpression('#^uploads/avatars/\d{4}/\d{2}/[a-f0-9]{32}\.jpg$#', $path);
        $this->assertTrue(bc_is_upload_path($path));
        $abs = bc_upload_abs($path);
        $this->assertFileExists($abs);
        [$w, $h, $type] = getimagesize($abs);
        $this->assertSame([512, 256, IMAGETYPE_JPEG], [$w, $h, $type]);
        $this->assertLessThan(strlen($this->pngBytes(2000, 1000)), filesize($abs));
    }

    public function testSmallImagesAreNotUpscaledAndTransparencyIsKept(): void
    {
        [$ok, $path] = bc_store_image($this->pngBytes(300, 200, true), 'chat');
        $this->assertTrue($ok);
        $this->assertStringEndsWith('.png', $path);
        $this->assertSame([300, 200], array_slice(getimagesize(bc_upload_abs($path)), 0, 2));
    }

    public function testNonImagesAndOversizedInputAreRejected(): void
    {
        $this->assertFalse(bc_store_image('<?php echo "pwned"; ?>', 'posts')[0]);
        $this->assertFalse(bc_store_image("GIF89a<?php system(\$_GET['c']); ?>", 'posts')[0]);
        $this->assertFalse(bc_store_image(str_repeat('a', UPLOAD_MAX_BYTES + 1), 'posts')[0]);
        $this->assertFalse(bc_store_image($this->pngBytes(10, 10), 'not-a-kind')[0]);
    }

    public function testRequestHelperAcceptsDataUrlsAndIgnoresExistingUrls(): void
    {
        $_POST['photo'] = 'data:image/png;base64,' . base64_encode($this->pngBytes(50, 50));
        [$ok, $path] = bc_image_from_request('photo', 'avatars');
        $this->assertTrue($ok);
        $this->assertTrue(bc_is_upload_path($path));

        $_POST['photo'] = 'media.php?f=avatars/2026/01/' . str_repeat('a', 32) . '.jpg';   // current photo sent back
        $this->assertSame([true, null], bc_image_from_request('photo', 'avatars'));
        unset($_POST['photo']);
        $this->assertSame([true, null], bc_image_from_request('photo', 'avatars'));

        $_POST['photo'] = 'data:image/png;base64,@@@not-base64@@@';
        $this->assertFalse(bc_image_from_request('photo', 'avatars')[0]);
    }

    public function testMultipartUploadIsStored(): void
    {
        $tmp = tempnam(sys_get_temp_dir(), 'bcup');
        file_put_contents($tmp, $this->pngBytes(64, 64));
        $_FILES['image'] = ['name' => 'x.png', 'type' => 'image/png', 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK, 'size' => filesize($tmp)];
        [$ok, $path] = bc_image_from_request('image', 'chat');
        $this->assertTrue($ok, (string)$path);
        $this->assertStringStartsWith('uploads/chat/', $path);
        @unlink($tmp);
    }

    public function testMediaUrlsAndSafeDeletion(): void
    {
        [, $path] = bc_store_image($this->pngBytes(20, 20), 'posts');
        $this->assertSame('media.php?f=' . rawurlencode(substr($path, 8)), bc_media_url($path));
        $this->assertSame('images/user.png', bc_media_url(null, 'images/user.png'));
        $this->assertSame('samples/cmh.jfif', bc_media_url('samples/cmh.jfif'));

        $this->assertFalse(bc_is_upload_path('uploads/../config/db.php'));
        $this->assertFalse(bc_is_upload_path('uploads/avatars/2026/01/' . str_repeat('a', 32) . '.php'));
        bc_delete_upload('config/db.php');                      // must be ignored
        $this->assertFileExists(dirname(__DIR__) . '/config/db.php');

        bc_delete_upload($path);
        $this->assertFileDoesNotExist(bc_upload_abs($path));
    }

    public function testDeletingAnAccountRemovesItsFiles(): void
    {
        [, $avatar] = bc_store_image($this->pngBytes(20, 20), 'avatars');
        [, $chat] = bc_store_image($this->pngBytes(20, 20), 'chat');
        $uid = $this->makeUser(['photo' => $avatar]);
        $other = $this->makeUser();
        self::$conn->query("INSERT INTO messages (sender_id, receiver_id, image) VALUES ($other, $uid, '$chat')");

        $this->assertTrue(bc_delete_user(self::$conn, $uid));
        $this->assertFileDoesNotExist(bc_upload_abs($avatar));
        $this->assertFileDoesNotExist(bc_upload_abs($chat));
        $this->assertSame(0, (int)$this->scalar("SELECT COUNT(*) FROM messages"));
    }
}
