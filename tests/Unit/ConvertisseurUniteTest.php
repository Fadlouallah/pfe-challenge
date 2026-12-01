<?php

namespace App\Tests\Unit;

use App\Domain\Exception\ConversionIncoherenteException;
use App\Enum\Unite;
use App\Service\ConvertisseurUnite;
use PHPUnit\Framework\TestCase;

class ConvertisseurUniteTest extends TestCase
{
    private ConvertisseurUnite $convertisseur;

    protected function setUp(): void
    {
        $this->convertisseur = new ConvertisseurUnite();
    }

    public function testConversionMasse(): void
    {
        self::assertEqualsWithDelta(1000.0, $this->convertisseur->convertir(1, Unite::KG, Unite::G), 1e-9);
        self::assertEqualsWithDelta(0.5, $this->convertisseur->convertir(500, Unite::G, Unite::KG), 1e-9);
    }

    public function testConversionVolume(): void
    {
        self::assertEqualsWithDelta(1000.0, $this->convertisseur->convertir(1, Unite::L, Unite::ML), 1e-9);
        self::assertEqualsWithDelta(250.0, $this->convertisseur->convertir(25, Unite::CL, Unite::ML), 1e-9);
        self::assertEqualsWithDelta(1.5, $this->convertisseur->convertir(150, Unite::CL, Unite::L), 1e-9);
    }

    public function testMemeUnite(): void
    {
        self::assertEqualsWithDelta(5.0, $this->convertisseur->convertir(5, Unite::PIECE, Unite::PIECE), 1e-9);
    }

    public function testVersBase(): void
    {
        self::assertEqualsWithDelta(2000.0, $this->convertisseur->versBase(2, Unite::KG), 1e-9);
    }

    public function testConversionIncoherenteEstRefusee(): void
    {
        $this->expectException(ConversionIncoherenteException::class);
        $this->convertisseur->convertir(1, Unite::KG, Unite::PIECE);
    }

    public function testVolumeVersMasseRefuse(): void
    {
        $this->expectException(ConversionIncoherenteException::class);
        $this->convertisseur->convertir(1, Unite::L, Unite::G);
    }
}
