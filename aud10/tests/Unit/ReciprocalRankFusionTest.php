<?php

namespace Tests\Unit;

use App\Actions\RetrieveChunks;
use PHPUnit\Framework\TestCase;

class ReciprocalRankFusionTest extends TestCase
{
    public function test_a_chunk_found_by_both_searches_wins(): void
    {
        // dense search: 7, 2, 9      keyword search: 2, 5, 7
        $scores = RetrieveChunks::fuse([7, 2, 9], [2, 5, 7]);

        $this->assertSame([2, 7, 5, 9], array_keys($scores));
        $this->assertEqualsWithDelta(1 / 62 + 1 / 61, $scores[2], 1e-12);
        $this->assertEqualsWithDelta(1 / 61 + 1 / 63, $scores[7], 1e-12);
        $this->assertEqualsWithDelta(1 / 62, $scores[5], 1e-12);
    }

    public function test_one_empty_list_keeps_the_order_of_the_other(): void
    {
        $this->assertSame([4, 8, 1], array_keys(RetrieveChunks::fuse([4, 8, 1], [])));
    }
}
