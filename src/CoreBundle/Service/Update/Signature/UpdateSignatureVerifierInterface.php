<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Service\Update\Signature;

use LiveLMS\CoreBundle\Service\Update\Dto\UpdateManifest;
use LiveLMS\CoreBundle\Service\Update\Dto\UpdatePackageVerificationResult;

interface UpdateSignatureVerifierInterface
{
    public function supports(UpdateManifest $manifest): bool;

    public function verify(
        string $packagePath,
        string $signaturePath,
        UpdateManifest $manifest,
        ?string $trustedPublicKey
    ): UpdatePackageVerificationResult;
}
