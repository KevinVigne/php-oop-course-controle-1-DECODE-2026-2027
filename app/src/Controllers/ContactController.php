<?php

namespace App\Controllers;

use App\Lib\Controllers\AbstractController;
use App\Lib\Http\Request;
use App\Lib\Http\Response;

class ContactController extends AbstractController
{
    public function process(Request $request): Response
    {
        if ($request->getMethod() === 'DELETE') {
            $filename = $this->getFilename($request);
            $filePath = $this->getContactPath($filename);
            $response = new Response();
            $response->headers['Content-Type'] = 'application/json';

            if (is_file($filePath) === false) {
                $response->statusCode = 404;
                $response->content = json_encode(['error' => 'Contact not found']);
                return $response;
            }

            unlink($filePath);

            $response->statusCode = 200;
            $response->content = json_encode(['method' => 'DELETE']);
            return $response;
        }

        if ($request->getMethod() === 'PATCH') {
            $filename = $this->getFilename($request);
            $filePath = $this->getContactPath($filename);
            $response = new Response();
            $response->headers['Content-Type'] = 'application/json';

            if (is_file($filePath) === false) {
                $response->statusCode = 404;
                $response->content = json_encode(['error' => 'Contact not found']);
                return $response;
            }

            $contactJson = file_get_contents($filePath);
            $contact = is_string($contactJson) ? json_decode($contactJson, true) : null;

            if (is_array($contact) === false) {
                $response->statusCode = 404;
                $response->content = json_encode(['error' => 'Contact not found']);
                return $response;
            }

            $allowedProperties = ['email', 'subject', 'message'];
            $body = $request->getBody();

            foreach (array_keys($body) as $property) {
                if (in_array($property, $allowedProperties, true) === false) {
                    $response->statusCode = 400;
                    $response->content = json_encode(['error' => 'Invalid contact form']);
                    return $response;
                }
            }

            $contact = array_replace($contact, $body);
            $contact['dateOfLastUpdate'] = time();

            $contactJson = json_encode($contact, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            file_put_contents($filePath, $contactJson);

            $response->statusCode = 200;
            $response->content = json_encode(['file' => $filename . '.json']);
            return $response;
        }

        if ($request->getMethod() === 'GET' && str_starts_with($request->getUri(), '/contact/')) {
            $filename = $this->getFilename($request);
            $filePath = $this->getContactPath($filename);
            $response = new Response();
            $response->headers['Content-Type'] = 'application/json';

            if (is_file($filePath) === false) {
                $response->statusCode = 404;
                $response->content = json_encode(['error' => 'Contact not found']);
                return $response;
            }

            $contactJson = file_get_contents($filePath);

            if ($contactJson === false) {
                $response->statusCode = 404;
                $response->content = json_encode(['error' => 'Contact not found']);
                return $response;
            }

            $response->statusCode = 200;
            $response->content = $contactJson;
            return $response;
        }

        if ($request->getMethod() === 'GET') {
            $contacts = [];
            $contactsDirectory = __DIR__ . '/../../var/contacts';

            foreach (glob($contactsDirectory . '/*.json') as $filePath) {
                $contactJson = file_get_contents($filePath);

                if ($contactJson === false) {
                    continue;
                }

                $contact = json_decode($contactJson, true);

                if (is_array($contact) === true) {
                    $contacts[] = $contact;
                }
            }

            $response = new Response();
            $response->statusCode = 200;
            $response->headers['Content-Type'] = 'application/json';
            $response->content = json_encode($contacts, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            return $response;
        }

        $body = $request->getBody();
        $requiredProperties = ['email', 'subject', 'message'];
        $hasOnlyAllowedProperties = count(array_diff(array_keys($body), $requiredProperties)) === 0;
        $hasAllRequiredProperties = true;

        foreach ($requiredProperties as $property) {
            if (array_key_exists($property, $body) === false) {
                $hasAllRequiredProperties = false;
            }
        }

        $response = new Response();

        if ($hasOnlyAllowedProperties === false || $hasAllRequiredProperties === false) {
            $response->statusCode = 400;
            $response->headers['Content-Type'] = 'application/json';
            $response->content = json_encode(['error' => 'Invalid contact form']);
            return $response;
        }

        $timestamp = time();
        $contact = [
            'email' => $body['email'],
            'subject' => $body['subject'],
            'message' => $body['message'],
            'dateOfCreation' => $timestamp,
            'dateOfLastUpdate' => $timestamp
        ];
        $fileName = $timestamp . '_' . $body['email'] . '.json';
        $filePath = $this->getContactPath(substr($fileName, 0, -5));
        $contactJson = json_encode($contact, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        file_put_contents($filePath, $contactJson);

        $response->statusCode = 201;
        $response->headers['Content-Type'] = 'application/json';
        $response->content = json_encode(['file' => $fileName]);
        return $response;
    }

    private function getFilename(Request $request): string
    {
        return basename(urldecode(substr($request->getUri(), strlen('/contact/'))));
    }

    private function getContactPath(string $filename): string
    {
        return __DIR__ . '/../../var/contacts/' . $filename . '.json';
    }
}