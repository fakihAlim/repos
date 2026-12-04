<?php

namespace App\Http\Controllers;

use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class OaiPmhController extends Controller
{
    public function handle(Request $request): Response
    {
        $verb = (string) $request->query('verb', '');
        $baseUrl = (string) config('repository.oai_base_url', url('/oai-pmh'));

        $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><OAI-PMH xmlns="http://www.openarchives.org/OAI/2.0/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xsi:schemaLocation="http://www.openarchives.org/OAI/2.0/ http://www.openarchives.org/OAI/2.0/OAI-PMH.xsd"/>');
        $xml->addChild('responseDate', now()->toIso8601ZuluString());

        $requestNode = $xml->addChild('request', htmlspecialchars($baseUrl, ENT_XML1));
        if ($verb !== '') {
            $requestNode->addAttribute('verb', $verb);
        }

        match ($verb) {
            'Identify' => $this->appendIdentify($xml, $baseUrl),
            'ListMetadataFormats' => $this->appendMetadataFormats($xml),
            'ListIdentifiers' => $this->appendListIdentifiers($xml, $request),
            'ListRecords' => $this->appendListRecords($xml, $request),
            'GetRecord' => $this->appendGetRecord($xml, $request),
            default => $this->appendError($xml, 'badVerb', 'Unsupported or missing OAI-PMH verb.'),
        };

        return response($xml->asXML(), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    private function appendIdentify(\SimpleXMLElement $xml, string $baseUrl): void
    {
        $identify = $xml->addChild('Identify');
        $identify->addChild('repositoryName', htmlspecialchars((string) config('repository.repository_name'), ENT_XML1));
        $identify->addChild('baseURL', htmlspecialchars($baseUrl, ENT_XML1));
        $identify->addChild('protocolVersion', '2.0');
        $identify->addChild('adminEmail', htmlspecialchars((string) config('repository.admin_email'), ENT_XML1));
        $identify->addChild('earliestDatestamp', '2020-01-01T00:00:00Z');
        $identify->addChild('deletedRecord', 'no');
        $identify->addChild('granularity', 'YYYY-MM-DDThh:mm:ssZ');
    }

    private function appendMetadataFormats(\SimpleXMLElement $xml): void
    {
        $formats = $xml->addChild('ListMetadataFormats');
        $dc = $formats->addChild('metadataFormat');
        $dc->addChild('metadataPrefix', 'oai_dc');
        $dc->addChild('schema', 'http://www.openarchives.org/OAI/2.0/oai_dc.xsd');
        $dc->addChild('metadataNamespace', 'http://www.openarchives.org/OAI/2.0/oai_dc/');
    }

    private function appendListIdentifiers(\SimpleXMLElement $xml, Request $request): void
    {
        $prefix = (string) $request->query('metadataPrefix', 'oai_dc');
        if ($prefix !== 'oai_dc') {
            $this->appendError($xml, 'cannotDisseminateFormat', 'Only oai_dc is supported.');

            return;
        }

        $submissions = Submission::query()->published()->latest('published_at')->limit(100)->get();
        $list = $xml->addChild('ListIdentifiers');
        foreach ($submissions as $submission) {
            $this->appendHeader($list, $submission);
        }
    }

    private function appendListRecords(\SimpleXMLElement $xml, Request $request): void
    {
        $prefix = (string) $request->query('metadataPrefix', 'oai_dc');
        if ($prefix !== 'oai_dc') {
            $this->appendError($xml, 'cannotDisseminateFormat', 'Only oai_dc is supported.');

            return;
        }

        $submissions = Submission::query()->published()->with('author')->latest('published_at')->limit(50)->get();
        $list = $xml->addChild('ListRecords');
        foreach ($submissions as $submission) {
            $record = $list->addChild('record');
            $this->appendHeader($record, $submission);
            $this->appendDublinCore($record, $submission);
        }
    }

    private function appendGetRecord(\SimpleXMLElement $xml, Request $request): void
    {
        $prefix = (string) $request->query('metadataPrefix', 'oai_dc');
        if ($prefix !== 'oai_dc') {
            $this->appendError($xml, 'cannotDisseminateFormat', 'Only oai_dc is supported.');

            return;
        }

        $identifier = (string) $request->query('identifier', '');
        $uuid = str_replace('oai:repository:', '', $identifier);

        $submission = Submission::query()->published()->with('author')->where('uuid', $uuid)->first();
        if (! $submission) {
            $this->appendError($xml, 'idDoesNotExist', 'The requested identifier does not exist.');

            return;
        }

        $getRecord = $xml->addChild('GetRecord');
        $record = $getRecord->addChild('record');
        $this->appendHeader($record, $submission);
        $this->appendDublinCore($record, $submission);
    }

    private function appendHeader(\SimpleXMLElement $parent, Submission $submission): void
    {
        $header = $parent->addChild('header');
        $header->addChild('identifier', 'oai:repository:'.$submission->uuid);
        $header->addChild('datestamp', ($submission->published_at ?? $submission->updated_at)->toIso8601ZuluString());
    }

    private function appendDublinCore(\SimpleXMLElement $record, Submission $submission): void
    {
        $metadata = $record->addChild('metadata');
        $dc = $metadata->addChild(
            'oai_dc:dc',
            null,
            'http://www.openarchives.org/OAI/2.0/oai_dc/'
        );

        $dcNs = 'http://purl.org/dc/elements/1.1/';
        $dc->addChild('dc:title', htmlspecialchars($submission->title, ENT_XML1), $dcNs);

        foreach ($submission->authorNamesForCitation() as $authorName) {
            $dc->addChild('dc:creator', htmlspecialchars($authorName, ENT_XML1), $dcNs);
        }

        $abstract = $submission->abstract_id ?: $submission->abstract_en;
        if (! empty($abstract)) {
            $dc->addChild('dc:description', htmlspecialchars($abstract, ENT_XML1), $dcNs);
        }

        foreach ($submission->keywordList() as $keyword) {
            $dc->addChild('dc:subject', htmlspecialchars($keyword, ENT_XML1), $dcNs);
        }

        $dc->addChild('dc:date', (string) $submission->year, $dcNs);
        $dc->addChild('dc:type', $submission->type->label(), $dcNs);
        $dc->addChild('dc:identifier', htmlspecialchars(route('works.show', $submission->uuid), ENT_XML1), $dcNs);
    }

    private function appendError(\SimpleXMLElement $xml, string $code, string $message): void
    {
        $err = $xml->addChild('error', htmlspecialchars($message, ENT_XML1));
        $err->addAttribute('code', $code);
    }
}
