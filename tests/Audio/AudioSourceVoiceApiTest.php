<?php

declare(strict_types=1);

namespace {
    /**
     * @return array<string, mixed>|false
     */
    function lenga_internal_audio_source_get_state(int $componentId): array|false
    {
        ++$GLOBALS['lenga_audio_source_test_state']['stateReads'];

        return $GLOBALS['lenga_audio_source_test_state']['state'] ?? false;
    }

    function lenga_internal_audio_source_set_pause_group(int $componentId, string $pauseGroup): bool
    {
        $GLOBALS['lenga_audio_source_test_state']['setPauseGroupCalls'][] = [
            'componentId' => $componentId,
            'pauseGroup' => $pauseGroup,
        ];
        $GLOBALS['lenga_audio_source_test_state']['state']['pauseGroup'] = $pauseGroup;

        return true;
    }

    /**
     * @param array<string, mixed>|null $clip
     */
    function lenga_internal_audio_source_play_one_shot(
        int $componentId,
        ?array $clip = null,
        float $volumeScale = 1.0
    ): bool {
        $GLOBALS['lenga_audio_source_test_state']['playOneShotCalls'][] = [
            'componentId' => $componentId,
            'clip' => $clip,
            'volumeScale' => $volumeScale,
        ];

        return $GLOBALS['lenga_audio_source_test_state']['playOneShotResult'] ?? true;
    }
}

namespace Lenga\Engine\Tests\Audio {
    use Lenga\Engine\Audio\AudioClip;
    use Lenga\Engine\Audio\AudioSource;
    use Lenga\Engine\Audio\Enumeration\AudioPauseGroup;
    use Lenga\Engine\Core\GameObject;
    use PHPUnit\Framework\TestCase;

    final class AudioSourceVoiceApiTest extends TestCase
    {
        protected function setUp(): void
        {
            $GLOBALS['lenga_audio_source_test_state'] = [
                'state' => [
                    'enabled' => true,
                    'clip' => null,
                    'outputAudioMixer' => null,
                    'outputChannelId' => 'master',
                    'playOnAwake' => false,
                    'loop' => false,
                    'volume' => 1.0,
                    'pitch' => 1.0,
                    'isPlaying' => false,
                    'isPaused' => false,
                ],
                'stateReads' => 0,
                'setPauseGroupCalls' => [],
                'playOneShotCalls' => [],
                'playOneShotResult' => true,
            ];
        }

        public function testPauseGroupDefaultsToIgnoreGameplayPauseAndRoundTrips(): void
        {
            $source = new AudioSource(new GameObject('Speaker'), 12);

            self::assertSame(AudioPauseGroup::IgnoreGameplayPause, $source->pauseGroup);

            $source->pauseGroup = AudioPauseGroup::Gameplay;

            self::assertSame(AudioPauseGroup::Gameplay, $source->pauseGroup);
            self::assertSame(
                [['componentId' => 12, 'pauseGroup' => 'Gameplay']],
                $GLOBALS['lenga_audio_source_test_state']['setPauseGroupCalls'],
            );
        }

        public function testStoppedReadsOneSnapshotOfPrimaryAndPauseState(): void
        {
            $source = new AudioSource(new GameObject('Speaker'), 19);
            $audio = &$GLOBALS['lenga_audio_source_test_state'];
            foreach ([[false, false, true], [true, false, false], [false, true, false]] as [$playing, $paused, $idle]) {
                $audio['state']['isPlaying'] = $playing;
                $audio['state']['isPaused'] = $paused;
                $audio['stateReads'] = 0;
                self::assertSame($idle, $source->isStopped);
                self::assertSame(1, $audio['stateReads']);
            }
        }

        public function testDeclinedOneShotReturnsFalseWithoutRetryOrPolling(): void
        {
            $source = new AudioSource(new GameObject('Speaker'), 19);
            $GLOBALS['lenga_audio_source_test_state']['playOneShotResult'] = false;
            self::assertFalse($source->playOneShot());
            self::assertCount(1, $GLOBALS['lenga_audio_source_test_state']['playOneShotCalls']);
            self::assertSame(0, $GLOBALS['lenga_audio_source_test_state']['stateReads']);
        }

        public function testPlayOneShotForwardsDefaultAndExplicitClipWithVolumeScale(): void
        {
            $source = new AudioSource(new GameObject('Speaker'), 19);
            $clip = AudioClip::fromSerializedReference([
                '__lengaAssetKind' => 'AudioClip',
                'assetPath' => 'Assets/Audio/hit.wav',
            ]);
            self::assertNotNull($clip);

            self::assertTrue($source->playOneShot());
            self::assertTrue($source->playOneShot($clip, 0.65));

            self::assertSame(
                [
                    ['componentId' => 19, 'clip' => null, 'volumeScale' => 1.0],
                    [
                        'componentId' => 19,
                        'clip' => ['__lengaAssetKind' => 'AudioClip', 'assetPath' => 'Assets/Audio/hit.wav'],
                        'volumeScale' => 0.65,
                    ],
                ],
                $GLOBALS['lenga_audio_source_test_state']['playOneShotCalls'],
            );
        }
    }
}
