<?php

namespace ChiaLien\A11yScanner;

use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * 依 WCAG 2.1 常見規則做靜態 HTML 掃描，無外部依賴，可獨立於任何框架使用。
 */
class A11yScanner
{
    public function scan(string $html): ScanResult
    {
        $issues = [];

        $dom = new DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        $xpath = new DOMXPath($dom);

        $issues = [
            ...$issues,
            ...$this->checkHtmlLang($xpath),
            ...$this->checkImageAlt($xpath),
            ...$this->checkFormLabels($xpath),
            ...$this->checkHeadingHierarchy($xpath),
            ...$this->checkEmptyLinks($xpath),
        ];

        return new ScanResult($this->score($issues), $issues);
    }

    private function checkHtmlLang(DOMXPath $xpath): array
    {
        $html = $xpath->query('//html')->item(0);
        if (! $html instanceof DOMElement || ! $html->getAttribute('lang')) {
            return [$this->issue('html-lang', '<html> 標籤缺少 lang 屬性，螢幕閱讀器無法判斷語系', 'error')];
        }

        return [];
    }

    private function checkImageAlt(DOMXPath $xpath): array
    {
        $issues = [];
        foreach ($xpath->query('//img') as $img) {
            if (! $img instanceof DOMElement || $img->getAttribute('alt') === '') {
                $issues[] = $this->issue('img-alt', '圖片缺少 alt 替代文字：'.$img->getAttribute('src'), 'error');
            }
        }

        return $issues;
    }

    private function checkFormLabels(DOMXPath $xpath): array
    {
        $issues = [];
        foreach ($xpath->query('//input[@type!="hidden" and @type!="submit"]') as $input) {
            if (! $input instanceof DOMElement) {
                continue;
            }
            $id = $input->getAttribute('id');
            $hasLabel = $id !== '' && $xpath->query("//label[@for='{$id}']")->length > 0;
            $hasAriaLabel = $input->getAttribute('aria-label') !== '';

            if (! $hasLabel && ! $hasAriaLabel) {
                $issues[] = $this->issue('form-label', '表單欄位缺少對應 <label> 或 aria-label', 'warning');
            }
        }

        return $issues;
    }

    private function checkHeadingHierarchy(DOMXPath $xpath): array
    {
        $issues = [];
        $lastLevel = 0;
        foreach ($xpath->query('//h1|//h2|//h3|//h4|//h5|//h6') as $heading) {
            $level = (int) substr($heading->nodeName, 1);
            if ($lastLevel > 0 && $level - $lastLevel > 1) {
                $issues[] = $this->issue('heading-skip', "標題階層跳級：h{$lastLevel} 之後直接出現 h{$level}", 'warning');
            }
            $lastLevel = $level;
        }

        return $issues;
    }

    private function checkEmptyLinks(DOMXPath $xpath): array
    {
        $issues = [];
        foreach ($xpath->query('//a') as $a) {
            if (! $a instanceof DOMElement) {
                continue;
            }
            $text = trim($a->textContent);
            $hasAriaLabel = $a->getAttribute('aria-label') !== '';
            if ($text === '' && ! $hasAriaLabel) {
                $issues[] = $this->issue('empty-link', '連結無文字內容也無 aria-label，螢幕閱讀器無法辨識', 'error');
            }
        }

        return $issues;
    }

    private function issue(string $rule, string $message, string $severity): array
    {
        return ['rule' => $rule, 'message' => $message, 'severity' => $severity];
    }

    private function score(array $issues): int
    {
        $score = 100;
        foreach ($issues as $issue) {
            $score -= $issue['severity'] === 'error' ? 10 : 5;
        }

        return max(0, $score);
    }
}
