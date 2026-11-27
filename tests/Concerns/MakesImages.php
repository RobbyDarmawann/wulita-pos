<?php

namespace Tests\Concerns;

use Illuminate\Http\UploadedFile;

trait MakesImages
{
    protected function makeValidJpg(int $width = 100, int $height = 100): UploadedFile
    {
        return UploadedFile::fake()->image('test.jpg', $width, $height)->size(500);
    }

    protected function makeValidPng(): UploadedFile
    {
        return UploadedFile::fake()->image('test.png', 100, 100)->size(300);
    }

    protected function makeOversizedImage(): UploadedFile
    {
        return UploadedFile::fake()->image('besar.jpg', 100, 100)->size(2100);
    }

    protected function makeSvgFile(): UploadedFile
    {
        return UploadedFile::fake()->create('icon.svg', 100, 'image/svg+xml');
    }

    protected function makePhpFile(): UploadedFile
    {
        return UploadedFile::fake()->create('shell.php', 100, 'application/x-php');
    }

    protected function makeTextAsJpg(): UploadedFile
    {
        return UploadedFile::fake()->create('dokumen.jpg', 100, 'text/plain');
    }
}
