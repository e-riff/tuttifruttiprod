<?php

declare(strict_types=1);

namespace App\Tests\Infrastructure;

use App\Domain\Enum\MediaTypeEnum;
use App\Infrastructure\Doctrine\Entity\Band;
use App\Infrastructure\Doctrine\Entity\Media;
use App\Infrastructure\Doctrine\Entity\MusicStyle;
use App\Infrastructure\Seo\SeoFactory;
use App\Infrastructure\Symfony\Controller\SitemapController;
use App\Infrastructure\Symfony\Form\MediaLinkType;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;

final class BandSeoTest extends KernelTestCase
{
    public function testBandMetadata(): void
    {
        $seoFactory = self::getContainer()->get(SeoFactory::class);
        $band = (new Band())->setName('En Douce');
        $request = Request::create('/groupes/en-douce');
        $seo = $seoFactory->createForRequest($request, 'band_show', $band);
        self::assertSame('En Douce – Panel Production', $seo['title']);
        self::assertStringContainsString('Découvrez En Douce sur Panel Production', $seo['description']);

        $band->addMusicStyle((new MusicStyle())->setName('jazz'));
        $seo = $seoFactory->createForRequest($request, 'band_show', $band);
        self::assertStringContainsString('groupe de jazz', $seo['description']);
    }

    public function testGroupDirectoryIsListed(): void
    {
        $response = self::getContainer()->get(SitemapController::class)->sitemapMain();
        self::assertStringContainsString('/groupes</loc>', (string) $response->getContent());
    }

    public function testLegacyFacebookLink(): void
    {
        $media = (new Media())->setMediaType(MediaTypeEnum::FACEBOOK)->setLink('leszazous.acappella');
        self::assertSame('https://www.facebook.com/leszazous.acappella', $media->getWebUrl());
        self::assertNull($media->setLink('javascript:alert(1)')->getWebUrl());
    }

    public function testLinkFieldRequiresAbsoluteUrl(): void
    {
        $_SERVER['DATABASE_URL'] ??= 'mysql://test:test@127.0.0.1:3306/test?serverVersion=8.0.37';
        $_ENV['DATABASE_URL'] ??= $_SERVER['DATABASE_URL'];
        $formFactory = self::getContainer()->get('form.factory');
        foreach (['leszazous.acappella', 'https://www.facebook.com/leszazous.acappella'] as $link) {
            $builder = $formFactory->createBuilder(options: ['csrf_protection' => false]);
            (new MediaLinkType())->buildForm($builder, []);
            $form = $builder->getForm();
            $form->submit(['link' => $link, 'mediaType' => 'Facebook']);
            self::assertSame(str_starts_with($link, 'https://'), $form->get('link')->isValid());
        }
    }
}
