<?php

declare(strict_types=1);

namespace FloksLV;

use GutLV\GutStrings;
use KloksLV\AikoRuntime;

class FloksRuntime
{
    private AikoRuntime $aiko;
    /** @var array<string, string> */
    private array $panels = [];
    /** @var array<string, array{id:string,x:float,y:float,w:float,h:float}> */
    private array $nodes = [];
    /** @var array<int, array{src:string,dst:string,label:string}> */
    private array $edges = [];
    private float $panX = 0.0;
    private float $panY = 0.0;

    public function __construct(?AikoRuntime $aiko = null)
    {
        $this->aiko = $aiko ?? new AikoRuntime();
    }

    public function aiko(): AikoRuntime { return $this->aiko; }

    public function validateContract(string $id, string $surface): bool
    {
        return !GutStrings::isBlank($id) && in_array($surface, ['ui', 'canvas-ui'], true);
    }

    public function mountPanel(string $id, string $title): void
    {
        $this->panels[$id] = $title;
    }

    /** @return array<int, string> */
    public function renderSummary(): array
    {
        $out = [];
        foreach ($this->panels as $k => $v) {
            $out[] = "{$k}:{$v}";
        }
        return $out;
    }

    public function addNode(string $id, float $x, float $y, float $w = 160.0, float $h = 80.0): void
    {
        $this->nodes[$id] = ['id' => $id, 'x' => $x, 'y' => $y, 'w' => $w, 'h' => $h];
    }

    public function connect(string $src, string $dst, string $label = ''): void
    {
        $this->edges[] = compact('src', 'dst', 'label');
    }

    public function moveNode(string $id, float $x, float $y): bool
    {
        if (!isset($this->nodes[$id])) {
            return false;
        }
        $this->nodes[$id]['x'] = $x;
        $this->nodes[$id]['y'] = $y;
        return true;
    }

    public function hitTest(float $px, float $py): ?string
    {
        foreach ($this->nodes as $n) {
            if ($px >= $n['x'] && $px <= $n['x'] + $n['w'] && $py >= $n['y'] && $py <= $n['y'] + $n['h']) {
                return $n['id'];
            }
        }
        return null;
    }

    public function pan(float $dx, float $dy): void
    {
        $this->panX += $dx;
        $this->panY += $dy;
    }

    /** @return array{0:float,1:float} */
    public function viewportPan(): array
    {
        return [$this->panX, $this->panY];
    }
}
