<?php

namespace App\Services;

use App\Models\A11yReport;
use App\Repositories\Contracts\A11yReportRepositoryInterface;
use ChiaLien\A11yScanner\A11yScanner;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class A11yScanService
{
    public function __construct(
        private readonly A11yReportRepositoryInterface $reports,
        private readonly A11yScanner $scanner,
    ) {}

    public function listForUser(int $userId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->reports->paginateForUser($userId, $perPage);
    }

    public function find(int $userId, int $id): A11yReport
    {
        $report = $this->reports->findOrFail($id);

        abort_if($report->user_id !== $userId, 404);

        return $report;
    }

    public function scan(int $userId, string $targetUrl): A11yReport
    {
        $report = $this->reports->create([
            'user_id' => $userId,
            'target_url' => $targetUrl,
            'status' => 'processing',
        ]);

        try {
            $ip = $this->resolvePublicIp($targetUrl);

            $html = Http::timeout(10)
                ->withOptions([
                    'allow_redirects' => false,
                    'curl' => [
                        CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                        CURLOPT_RESOLVE => [$this->curlResolveEntry($targetUrl, $ip)],
                    ],
                ])
                ->get($targetUrl)
                ->throw()
                ->body();
            $result = $this->scanner->scan($html);

            return $this->reports->update($report, [
                'status' => 'completed',
                'score' => $result->score,
                'issues' => $result->issues,
            ]);
        } catch (\Throwable $e) {
            Log::warning('A11y scan failed', ['url' => $targetUrl, 'message' => $e->getMessage()]);

            return $this->reports->update($report, ['status' => 'failed']);
        }
    }

    /**
     * Blocks SSRF: resolves the target to an IPv4 address, rejects internal/loopback/
     * link-local/reserved ranges, and returns the validated IP so the caller can pin
     * the actual connection to it via CURLOPT_RESOLVE — otherwise a second, independent
     * DNS lookup made by the HTTP client could resolve to a different (private) address
     * (DNS rebinding). IPv6 is disabled for the request (CURLOPT_IPRESOLVE) rather than
     * validated, since curl would otherwise be free to connect over an unvalidated AAAA
     * record even when the A record checks out. Redirects must also be disabled by the
     * caller, since a validated public host can still redirect to an internal address.
     */
    private function resolvePublicIp(string $url): string
    {
        $host = parse_url($url, PHP_URL_HOST);
        $scheme = parse_url($url, PHP_URL_SCHEME);

        if (! $host || ! in_array($scheme, ['http', 'https'], true)) {
            throw new \InvalidArgumentException('Unsupported URL scheme.');
        }

        $ips = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) ? [$host] : (gethostbynamel($host) ?: []);

        if (empty($ips)) {
            throw new \InvalidArgumentException('Unable to resolve host to an IPv4 address.');
        }

        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw new \InvalidArgumentException('Target host resolves to a disallowed address.');
            }
        }

        return $ips[0];
    }

    private function curlResolveEntry(string $url, string $ip): string
    {
        $host = parse_url($url, PHP_URL_HOST);
        $port = parse_url($url, PHP_URL_PORT) ?? (parse_url($url, PHP_URL_SCHEME) === 'https' ? 443 : 80);

        return "{$host}:{$port}:{$ip}";
    }
}
