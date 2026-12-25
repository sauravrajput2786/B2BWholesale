<?php

declare(strict_types=1);

namespace B2B\WholesaleCustomer\Controller\View;

use B2B\WholesaleCustomer\ViewModel\ProfilePhoto;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\RawFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\ReadInterface;

/**
 * Shows a customer's profile photo. Files in pub/media/customer are blocked by Magento's own
 * .htaccess, so this is the public way to read that one attribute file and nothing else.
 */
class Index implements HttpGetActionInterface
{
    private const MIME_TYPES = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
    private const CACHE_SECONDS = 86400;

    private ReadInterface $mediaDirectory;

    public function __construct(
        private readonly RequestInterface $request,
        private readonly RawFactory $rawFactory,
        private readonly CustomerRepositoryInterface $customerRepository,
        Filesystem $filesystem
    ) {
        $this->mediaDirectory = $filesystem->getDirectoryRead(DirectoryList::MEDIA);
    }

    public function execute(): ResultInterface
    {
        $result = $this->rawFactory->create();

        $path = $this->getPhotoPath((int)$this->request->getParam('id'));
        $extension = $path ? strtolower(pathinfo($path, PATHINFO_EXTENSION)) : '';
        if (!$path || !isset(self::MIME_TYPES[$extension]) || !$this->mediaDirectory->isFile($path)) {
            return $result->setHttpResponseCode(404);
        }

        return $result
            ->setHeader('Content-Type', self::MIME_TYPES[$extension], true)
            ->setHeader('Cache-Control', 'public, max-age=' . self::CACHE_SECONDS, true)
            ->setContents($this->mediaDirectory->readFile($path));
    }

    private function getPhotoPath(int $customerId): ?string
    {
        if ($customerId <= 0) {
            return null;
        }

        try {
            $attribute = $this->customerRepository->getById($customerId)
                ->getCustomAttribute(ProfilePhoto::ATTRIBUTE_CODE);
        } catch (NoSuchEntityException) {
            return null;
        }

        $value = $attribute ? (string)$attribute->getValue() : '';
        if ($value === '' || str_contains($value, '..')) {
            return null;
        }

        return 'customer/' . ltrim($value, '/');
    }
}
