<?php

namespace App\Service;

use Aws\S3\S3Client;

class SeaweedS3Service
{
    private readonly S3Client $s3Client;

    public function __construct(
        string $endpoint,
        string $region,
        string $accessKey,
        string $secretKey,
        private readonly string $bucket,
        ?S3Client $s3Client = null
    ) {
        $this->s3Client = $s3Client ?? new S3Client([
            'version' => 'latest',
            'region' => $region,
            'endpoint' => $endpoint,
            'use_path_style_endpoint' => true,
            'credentials' => [
                'key' => $accessKey,
                'secret' => $secretKey,
            ],
        ]);
    }

    public function uploadFile(
        string $key,
        string $filePath,
        string $contentType = "application/octet-stream"
    ): void {
        $this->s3Client->putObject([
            'Bucket' => $this->bucket,
            'Key' => $key,
            'SourceFile' => $filePath,
            'ContentType' => $contentType,
        ]);
    }

    public function download(string $key): object
    {
        $result = $this->s3Client->getObject([
            'Bucket' => $this->bucket,
            'Key' => $key,
        ]);

        return $result['Body'];
    }

    public function delete(string $key): void
    {
        $this->s3Client->deleteObject([
            'Bucket' => $this->bucket,
            'Key' => $key,
        ]);
    }
}