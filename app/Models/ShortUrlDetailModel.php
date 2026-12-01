<?php

namespace App\Models;

use CodeIgniter\Model;

class ShortUrlDetailModel extends Model
{
    protected $table            = 'short_url_details';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = ['short_url_id', 'link_name', 'original_url', 'clicks'];

    /**
     * Đồng bộ danh sách link con của một short_url theo thứ tự mới,
     * giữ nguyên ID và số lượt clicks cho các URL không đổi để tránh làm gãy link /go/{code}/{detailId} đang mở.
     *
     * @param list<array{name: string, url: string}> $validLinks
     */
    public function syncLinks(int $shortUrlId, array $validLinks): void
    {
        $existingRows = $this->where('short_url_id', $shortUrlId)
            ->orderBy('id', 'ASC')
            ->findAll();

        $existingByUrl = [];
        foreach ($existingRows as $row) {
            $existingByUrl[(string) $row['original_url']][] = $row;
        }

        $keptIds    = [];
        $lastKeptId = 0;

        foreach ($validLinks as $link) {
            $url  = (string) $link['url'];
            $name = (string) $link['name'];

            $matched = !empty($existingByUrl[$url]) ? array_shift($existingByUrl[$url]) : null;

            if ($matched !== null && (int) $matched['id'] > $lastKeptId) {
                $matchedId = (int) $matched['id'];
                if ((string) $matched['link_name'] !== $name) {
                    $this->update($matchedId, ['link_name' => $name]);
                }
                $keptIds[]  = $matchedId;
                $lastKeptId = $matchedId;
            } else {
                $preservedClicks = $matched !== null ? (int) ($matched['clicks'] ?? 0) : 0;
                $this->insert([
                    'short_url_id' => $shortUrlId,
                    'link_name'    => $name,
                    'original_url' => $url,
                    'clicks'       => $preservedClicks,
                ]);
                $newId      = (int) $this->getInsertID();
                $keptIds[]  = $newId;
                $lastKeptId = $newId;
            }
        }

        $deleteBuilder = $this->where('short_url_id', $shortUrlId);
        if (!empty($keptIds)) {
            $deleteBuilder->whereNotIn('id', $keptIds);
        }
        $deleteBuilder->delete();
    }
}
