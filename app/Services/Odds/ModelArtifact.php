<?php

namespace App\Services\Odds;

use Illuminate\Filesystem\Filesystem;

class ModelArtifact
{
    protected string $path;
    protected Filesystem $files;

    /** @var array<string,float> */
    protected array $weights = [];
    protected float $bias = 0.0;
    protected float $learningRate = 0.01;
    protected float $l2 = 0.0001;

    public function __construct(?string $path = null, ?Filesystem $files = null)
    {
        $this->path = $path ?? storage_path('app/ml/model.json');
        $this->files = $files ?? new Filesystem();
        $this->load();
    }

    /**
     * @param  array<string,float|int|null>  $features
     */
    public function predict(array $features): float
    {
        $dot = $this->bias;
        foreach ($features as $name => $value) {
            if (! is_numeric($value)) {
                continue;
            }
            $dot += ($this->weights[$name] ?? 0.0) * (float) $value;
        }

        return $this->sigmoid($dot);
    }

    /**
     * Simple online update (logistic regression with L2).
     *
     * @param  array<string,float|int|null>  $features
     * @param  int  $label 1 for win, 0 for loss
     */
    public function update(array $features, int $label): void
    {
        $label = $label > 0 ? 1 : 0;
        $pred = $this->predict($features);
        $error = $pred - $label; // derivative of logloss

        foreach ($features as $name => $value) {
            if (! is_numeric($value)) {
                continue;
            }
            $w = $this->weights[$name] ?? 0.0;
            $grad = $error * (float) $value + $this->l2 * $w;
            $w -= $this->learningRate * $grad;
            $this->weights[$name] = $w;
        }

        // Bias update
        $this->bias -= $this->learningRate * $error;

        $this->persist();
    }

    /**
     * @return array<string,float>
     */
    public function weights(): array
    {
        return $this->weights;
    }

    protected function load(): void
    {
        if (! $this->files->exists($this->path)) {
            $this->bootstrapDefaults();
            $this->persist();
            return;
        }

        $data = json_decode((string) $this->files->get($this->path), true);
        if (! is_array($data)) {
            $this->bootstrapDefaults();
            return;
        }

        $this->weights = $data['weights'] ?? [];
        $this->bias = (float) ($data['bias'] ?? 0.0);
        $this->learningRate = (float) ($data['learning_rate'] ?? 0.01);
        $this->l2 = (float) ($data['l2'] ?? 0.0001);
    }

    protected function persist(): void
    {
        $dir = dirname($this->path);
        if (! $this->files->isDirectory($dir)) {
            $this->files->makeDirectory($dir, 0755, true);
        }

        $this->files->put(
            $this->path,
            json_encode([
                'weights' => $this->weights,
                'bias' => $this->bias,
                'learning_rate' => $this->learningRate,
                'l2' => $this->l2,
                'updated_at' => now()->toIso8601String(),
            ], JSON_PRETTY_PRINT)
        );
    }

    protected function sigmoid(float $x): float
    {
        return 1 / (1 + exp(-1 * $x));
    }

    protected function bootstrapDefaults(): void
    {
        // Small starting weights favoring consensus a bit.
        $this->weights = [
            'consensus_prob' => 1.2,
            'implied_prob' => -0.6,
            'price_edge' => 0.8,
            'team_win_rate_global' => 0.4,
            'team_win_rate_user' => 0.5,
            'opponent_win_rate_global' => -0.3,
            'rest_days' => 0.05,
            'recent_team_form' => 0.4,
            'recent_user_form' => 0.2,
            'line_value' => 0.9,
        ];
        $this->bias = 0.0;
    }
}


