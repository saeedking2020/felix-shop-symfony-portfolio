<?php

namespace App\Tests\Unit;

use App\Service\UploaderHelper;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\AsciiSlugger;

final class UploaderTest extends TestCase
{
    public function testUploadPreservesContentsAndDeletionIsRepeatable(): void
    {
        $root = sys_get_temp_dir().'/felix-'.bin2hex(random_bytes(8));
        mkdir($root);
        $helper = new UploaderHelper($root, new AsciiSlugger('en'));
        $source = $root.'/source';
        file_put_contents($source, 'sample file');
        try {
            $name = $helper->uploadProductImage(new UploadedFile($source, 'My Sample.txt', test: true));
            self::assertMatchesRegularExpression('/^My-Sample-[a-f0-9]+\.txt$/', $name);
            self::assertSame('sample file', file_get_contents($helper->getTargetDirectory().'/'.$name));
            $helper->deleteProductImage($name);
            $helper->deleteProductImage($name);
            self::assertFileDoesNotExist($helper->getTargetDirectory().'/'.$name);
        } finally {
            (new \Symfony\Component\Filesystem\Filesystem())->remove($root);
        }
    }
}
