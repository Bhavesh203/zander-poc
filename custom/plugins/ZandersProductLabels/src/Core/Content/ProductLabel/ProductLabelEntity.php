<?php

declare(strict_types=1);

namespace ZandersProductLabels\Core\Content\ProductLabel;

use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;

class ProductLabelEntity extends Entity
{
    use EntityIdTrait;

    protected string $name;
    protected string $text;
    protected string $bgColor = '#991020';
    protected string $textColor = '#ffffff';
    protected string $position = 'top-left';
    protected string $shape = 'rounded';
    protected int $priority = 0;
    protected bool $active = true;

    public function getName(): string { return $this->name; }
    public function setName(string $name): void { $this->name = $name; }
    public function getText(): string { return $this->text; }
    public function setText(string $text): void { $this->text = $text; }
    public function getBgColor(): string { return $this->bgColor; }
    public function setBgColor(string $bgColor): void { $this->bgColor = $bgColor; }
    public function getTextColor(): string { return $this->textColor; }
    public function setTextColor(string $textColor): void { $this->textColor = $textColor; }
    public function getPosition(): string { return $this->position; }
    public function setPosition(string $position): void { $this->position = $position; }
    public function getShape(): string { return $this->shape; }
    public function setShape(string $shape): void { $this->shape = $shape; }
    public function getPriority(): int { return $this->priority; }
    public function setPriority(int $priority): void { $this->priority = $priority; }
    public function isActive(): bool { return $this->active; }
    public function setActive(bool $active): void { $this->active = $active; }
}

