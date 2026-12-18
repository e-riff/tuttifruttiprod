<?php

declare(strict_types=1);

namespace App\Infrastructure\Doctrine\Entity;

use App\Domain\Enum\MediaTypeEnum;
use App\Domain\Model\IdentifiableInterface;
use App\Domain\Model\TimestampableInterface;
use App\Infrastructure\Doctrine\Entity\Behavior\IdentifiableTrait;
use App\Infrastructure\Doctrine\Entity\Behavior\TimestampableTrait;
use App\Infrastructure\Doctrine\Repository\MediaRepository;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Validator\Constraints as Assert;
use Vich\UploaderBundle\Mapping\Attribute as Vich;

#[ORM\Entity(repositoryClass: MediaRepository::class)]
#[UniqueEntity(
    fields: ['link', 'band'],
    message: 'Lien déjà utilisé pour ce groupe',
)]
#[Vich\Uploadable]
class Media implements IdentifiableInterface, TimestampableInterface
{
    use IdentifiableTrait;
    use TimestampableTrait;

    #[ORM\Column(type: Types::STRING, length: 255)]
    private ?string $link = null;

    #[ORM\ManyToOne(inversedBy: 'medias')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Band $band = null;

    #[ORM\Column(type: Types::STRING, length: 80, enumType: MediaTypeEnum::class)]
    private MediaTypeEnum $mediaType;

    #[Vich\UploadableField(mapping: 'media_picture', fileNameProperty: 'link', size: 'pictureSize')]
    #[Assert\File(
        maxSize: '3M',
        mimeTypes: ['image/jpeg', 'image/png', 'image/webp', 'image/gif'],
    )]
    private ?File $pictureFile = null;

    #[ORM\Column(type: Types::INTEGER, nullable: true)]
    private ?int $pictureSize = null;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => true])]
    private bool $isActive = true;

    public function getLink(): ?string
    {
        return $this->link;
    }

    public function getWebUrl(): ?string
    {
        if (null === $this->link) {
            return null;
        }

        if (preg_match('~^https?://~i', $this->link) && filter_var($this->link, FILTER_VALIDATE_URL)) {
            return $this->link;
        }

        // Older social links sometimes contain only the profile name.
        if (!preg_match('/^@?[a-zA-Z0-9_][a-zA-Z0-9_.]*$/D', $this->link)) {
            return null;
        }

        $profile = ltrim($this->link, '@');

        return match ($this->mediaType) {
            MediaTypeEnum::FACEBOOK => "https://www.facebook.com/{$profile}",
            MediaTypeEnum::INSTAGRAM => "https://www.instagram.com/{$profile}",
            default => null,
        };
    }

    public function setLink(?string $link): self
    {
        $this->link = $link;

        return $this;
    }

    public function getBand(): ?Band
    {
        return $this->band;
    }

    public function setBand(?Band $band): self
    {
        $this->band = $band;

        return $this;
    }

    public function getMediaType(): MediaTypeEnum
    {
        return $this->mediaType;
    }

    public function setMediaType(MediaTypeEnum $mediaType): self
    {
        $this->mediaType = $mediaType;

        return $this;
    }

    public function getPictureSize(): ?int
    {
        return $this->pictureSize;
    }

    public function setPictureSize(?int $pictureSize): self
    {
        $this->pictureSize = $pictureSize;

        return $this;
    }

    public function setPictureFile(?File $pictureFile = null): void
    {
        $this->pictureFile = $pictureFile;

        if (null !== $pictureFile) {
            $this->setUpdatedAt(new DateTimeImmutable());
        }
    }

    public function getPictureFile(): ?File
    {
        return $this->pictureFile;
    }

    public function isIsActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): self
    {
        $this->isActive = $isActive;

        return $this;
    }
}
