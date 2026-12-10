<?php

namespace Tests\Unit\Support;

use App\Support\IranIdentityValidator;
use PHPUnit\Framework\TestCase;

class IranIdentityValidatorTest extends TestCase
{
    public function test_valid_national_ids(): void
    {
        $this->assertTrue(IranIdentityValidator::isValidNationalId('0013542419'));
        $this->assertTrue(IranIdentityValidator::isValidNationalId('0499370899'));
        $this->assertFalse(IranIdentityValidator::isValidNationalId('1234567890'));
        $this->assertFalse(IranIdentityValidator::isValidNationalId('0000000000'));
    }

    public function test_valid_company_national_ids(): void
    {
        $this->assertTrue(IranIdentityValidator::isValidCompanyNationalId('10100302783'));
        $this->assertFalse(IranIdentityValidator::isValidCompanyNationalId('10100302786'));
        $this->assertFalse(IranIdentityValidator::isValidCompanyNationalId('11111111111'));
    }

    public function test_postal_code_must_be_ten_digits(): void
    {
        $this->assertTrue(IranIdentityValidator::isValidPostalCode('7613654111'));
        $this->assertFalse(IranIdentityValidator::isValidPostalCode('12345'));
        $this->assertFalse(IranIdentityValidator::isValidPostalCode('abcdefghij'));
    }
}
