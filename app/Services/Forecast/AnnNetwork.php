<?php

namespace App\Services\Forecast;

use RuntimeException;

/**
 * Jaringan saraf feed-forward + backpropagation, PHP murni (FR-08).
 * Aktivasi sigmoid biner, tanpa dependency ML eksternal.
 */
final class AnnNetwork
{
    /** @var array<int, array<int, array<int, float>>> */
    private array $weights = [];

    /** @var array<int, array<int, float>> */
    private array $biases = [];

    /**
     * @param  array<int, int>  $layers  contoh [12, 12, 1]
     */
    public function __construct(
        private readonly array $layers,
        private readonly float $learningRate = 0.1,
        private readonly int $maxEpochs = 1000,
        private readonly ?float $targetError = null,
        ?int $seed = null,
    ) {
        if (count($layers) < 2) {
            throw new RuntimeException('Jaringan butuh minimal 2 layer.');
        }

        if ($seed !== null) {
            mt_srand($seed);
        }

        for ($layer = 1; $layer < count($layers); $layer++) {
            $fanIn = max(1, $layers[$layer - 1]);
            $limit = 1 / sqrt($fanIn);

            for ($node = 0; $node < $layers[$layer]; $node++) {
                for ($prev = 0; $prev < $layers[$layer - 1]; $prev++) {
                    $this->weights[$layer][$node][$prev] = $this->random($limit);
                }

                $this->biases[$layer][$node] = 0.0;
            }
        }
    }

    /**
     * @param  array<int, array<int, float>>  $samples
     * @param  array<int, float>  $targets
     * @param  (callable(int, float): void)|null  $onEpoch
     */
    public function train(array $samples, array $targets, ?callable $onEpoch = null): float
    {
        $count = count($samples);

        if ($count === 0) {
            throw new RuntimeException('Dataset latih kosong.');
        }

        $mse = INF;

        for ($epoch = 1; $epoch <= $this->maxEpochs; $epoch++) {
            $sumError = 0.0;

            /** @var array<int, array<int, float>> $weightGrad */
            $weightGrad = [];
            /** @var array<int, float> $biasGrad */
            $biasGrad = [];

            foreach ($samples as $index => $input) {
                $activations = $this->forward($input);
                $output = $activations[count($this->layers) - 1][0];
                $error = $targets[$index] - $output;

                $sumError += $error * $error;

                $deltas = [];
                $lastLayer = count($this->layers) - 1;
                $deltas[$lastLayer][0] = $error * $output * (1 - $output);

                for ($layer = $lastLayer - 1; $layer >= 1; $layer--) {
                    for ($node = 0; $node < $this->layers[$layer]; $node++) {
                        $sum = 0.0;

                        foreach ($this->weights[$layer + 1] as $nextNode => $row) {
                            $sum += $deltas[$layer + 1][$nextNode] * $row[$node];
                        }

                        $activation = $activations[$layer][$node];
                        $deltas[$layer][$node] = $sum * $activation * (1 - $activation);
                    }
                }

                for ($layer = 1; $layer < count($this->layers); $layer++) {
                    for ($node = 0; $node < $this->layers[$layer]; $node++) {
                        foreach ($this->weights[$layer][$node] as $prev => $weight) {
                            $weightGrad[$layer][$node][$prev] = ($weightGrad[$layer][$node][$prev] ?? 0)
                                + $deltas[$layer][$node] * $activations[$layer - 1][$prev];
                        }

                        $biasGrad[$layer][$node] = ($biasGrad[$layer][$node] ?? 0) + $deltas[$layer][$node];
                    }
                }
            }

            $mse = $sumError / $count;
            $scale = $this->learningRate / $count;

            for ($layer = 1; $layer < count($this->layers); $layer++) {
                for ($node = 0; $node < $this->layers[$layer]; $node++) {
                    foreach ($this->weights[$layer][$node] as $prev => $weight) {
                        $this->weights[$layer][$node][$prev] = $weight + $scale * $weightGrad[$layer][$node][$prev];
                    }

                    $this->biases[$layer][$node] += $scale * $biasGrad[$layer][$node];
                }
            }

            if ($onEpoch !== null) {
                $onEpoch($epoch, $mse);
            }

            if ($this->targetError !== null && $mse <= $this->targetError) {
                break;
            }
        }

        return $mse;
    }

    /**
     * @param  array<int, float>  $input
     */
    public function predict(array $input): float
    {
        $activations = $this->forward($input);

        return $activations[count($this->layers) - 1][0];
    }

    /**
     * @param  array<int, float>  $input
     * @return array<int, array<int, float>>
     */
    private function forward(array $input): array
    {
        $activations = [0 => array_values($input)];

        for ($layer = 1; $layer < count($this->layers); $layer++) {
            for ($node = 0; $node < $this->layers[$layer]; $node++) {
                $sum = $this->biases[$layer][$node] ?? 0.0;

                foreach ($this->weights[$layer][$node] as $prev => $weight) {
                    $sum += $weight * ($activations[$layer - 1][$prev] ?? 0.0);
                }

                $activations[$layer][$node] = 1 / (1 + exp(-$sum));
            }
        }

        return $activations;
    }

    private function random(float $limit): float
    {
        return ((mt_rand() / mt_getrandmax()) * 2 - 1) * $limit;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'layers' => $this->layers,
            'learning_rate' => $this->learningRate,
            'max_epochs' => $this->maxEpochs,
            'target_error' => $this->targetError,
            'weights' => $this->weights,
            'biases' => $this->biases,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromArray(array $payload): self
    {
        /** @var array<int, int> $layers */
        $layers = $payload['layers'];

        $network = new self(
            $layers,
            (float) $payload['learning_rate'],
            (int) ($payload['max_epochs'] ?? 1),
            isset($payload['target_error']) ? (float) $payload['target_error'] : null,
        );

        $network->weights = $payload['weights'];
        $network->biases = $payload['biases'];

        return $network;
    }

    /**
     * Normalisasi 0,8*(x-min)/(max-min)+0,1 sesuai jurnal acuan.
     */
    public static function normalize(float $value, float $min, float $max): float
    {
        if ($max <= $min) {
            return 0.5;
        }

        return 0.8 * (($value - $min) / ($max - $min)) + 0.1;
    }

    public static function denormalize(float $value, float $min, float $max): float
    {
        if ($max <= $min) {
            return $min;
        }

        return (($value - 0.1) / 0.8) * ($max - $min) + $min;
    }
}
