<?php

declare(strict_types=1);

use Studeo\IdentityLivewire\Tests\ChallengeTestCase;
use Studeo\IdentityLivewire\Tests\CredentialsOffTestCase;
use Studeo\IdentityLivewire\Tests\FeaturesOffTestCase;
use Studeo\IdentityLivewire\Tests\GuardsTestCase;
use Studeo\IdentityLivewire\Tests\HostEmptyTestCase;
use Studeo\IdentityLivewire\Tests\HostProvidingTestCase;
use Studeo\IdentityLivewire\Tests\LoginTestCase;
use Studeo\IdentityLivewire\Tests\ProductionTestCase;
use Studeo\IdentityLivewire\Tests\ProfileTestCase;
use Studeo\IdentityLivewire\Tests\ProvidingTestCase;
use Studeo\IdentityLivewire\Tests\RegisterTestCase;
use Studeo\IdentityLivewire\Tests\TestCase;

uses(TestCase::class)->in('Account');
uses(TestCase::class)->in('Feature');
uses(GuardsTestCase::class)->in('Guards');
uses(HostProvidingTestCase::class)->in('Install');
uses(LoginTestCase::class)->in('Login');
uses(ChallengeTestCase::class)->in('Challenge');
uses(RegisterTestCase::class)->in('Register');
uses(TestCase::class)->in('Recovery');
uses(FeaturesOffTestCase::class)->in('FeaturesOff');
uses(CredentialsOffTestCase::class)->in('CredentialsOff');
uses(HostEmptyTestCase::class)->in('InstallEmpty');
uses(ProvidingTestCase::class)->in('Providing');
uses(ProductionTestCase::class)->in('Production');
uses(ProfileTestCase::class)->in('Profile');
