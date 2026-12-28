<?php
/**
 * Plugin Name: BPM Music Genre Explorer
 * Description: Interactive BPM music genre & multilingual song explorer with Web Audio API metronome. Use shortcode [bpm_explorer].
 * Version: 1.0.0
 * Author: penguinmama
 * Text Domain: bpm-explorer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BPM_EXPLORER_VERSION', '1.0.0' );
define( 'BPM_EXPLORER_DIR', plugin_dir_path( __FILE__ ) );
define( 'BPM_EXPLORER_URL', plugin_dir_url( __FILE__ ) );

function bpm_explorer_get_data() {
	$json_path = BPM_EXPLORER_DIR . 'data/bpm-genres.json';
	if ( ! file_exists( $json_path ) ) {
		return array();
	}
	$raw  = file_get_contents( $json_path );
	$data = json_decode( $raw, true );
	return is_array( $data ) ? $data : array();
}

function bpm_explorer_register_assets() {
	wp_register_style(
		'bpm-explorer-style',
		BPM_EXPLORER_URL . 'assets/bpm-explorer.css',
		array(),
		BPM_EXPLORER_VERSION
	);
	wp_register_script(
		'bpm-explorer-script',
		BPM_EXPLORER_URL . 'assets/bpm-explorer.js',
		array(),
		BPM_EXPLORER_VERSION,
		true
	);
}
add_action( 'wp_enqueue_scripts', 'bpm_explorer_register_assets' );

function bpm_explorer_render_shortcode() {
	wp_enqueue_style( 'bpm-explorer-style' );
	wp_enqueue_script( 'bpm-explorer-script' );

	$ranges     = bpm_explorer_get_data();
	$lang_order = array( '中文', '英文', '韓文', '日文' );

	ob_start();
	?>
	<section id="bpm-explorer-root" aria-label="BPM 曲風探索互動工具">
		<div class="bpmx-hero">
			<span class="bpmx-badge">BPM STYLE EXPLORER · 60 – 180 BPM</span>
		</div>

		<div class="bpmx-controls">
			<div class="bpmx-slider-row">
				<label class="bpmx-slider-label" for="bpmx-slider">BPM 速度篩選滑桿（60 – 180 BPM）</label>
				<span id="bpmx-slider-value" class="bpmx-slider-value">全部區間 (60 – 180 BPM)</span>
			</div>
			<input id="bpmx-slider" class="bpmx-slider" type="range" min="60" max="180" step="1" value="110" aria-label="選擇 BPM 速度" />

			<div class="bpmx-tabs" role="group" aria-label="BPM 區間快速標籤">
				<button type="button" class="bpmx-tab is-active" data-range-tab="all">全部區間</button>
				<?php foreach ( $ranges as $item ) : ?>
					<button
						type="button"
						class="bpmx-tab"
						data-range-tab="<?php echo esc_attr( $item['id'] ); ?>"
						data-typical-bpm="<?php echo esc_attr( $item['typicalBpm'] ); ?>"
					><?php echo esc_html( $item['range'] ); ?></button>
				<?php endforeach; ?>
			</div>

			<div class="bpmx-tabs" role="group" aria-label="歌曲語言篩選">
				<button type="button" class="bpmx-tab is-active" data-lang-tab="all">全部語言</button>
				<?php foreach ( $lang_order as $lang ) : ?>
					<button type="button" class="bpmx-tab" data-lang-tab="<?php echo esc_attr( $lang ); ?>"><?php echo esc_html( $lang ); ?></button>
				<?php endforeach; ?>
			</div>

			<p id="bpmx-filter-status" class="bpmx-filter-status">目前顯示全部 <?php echo count( $ranges ); ?> 個 BPM 音樂區間（60 – 180 BPM）。</p>
		</div>

		<div class="bpmx-grid">
			<?php foreach ( $ranges as $item ) : ?>
				<?php
				$grouped_songs = array();
				foreach ( $lang_order as $lang_key ) {
					$grouped_songs[ $lang_key ] = array();
				}
				if ( ! empty( $item['songs'] ) && is_array( $item['songs'] ) ) {
					foreach ( $item['songs'] as $song ) {
						$lang = isset( $song['lang'] ) ? $song['lang'] : '其他';
						if ( ! isset( $grouped_songs[ $lang ] ) ) {
							$grouped_songs[ $lang ] = array();
						}
						$grouped_songs[ $lang ][] = $song;
					}
				}
				?>
				<article
					class="bpmx-card"
					data-bpm-card="<?php echo esc_attr( $item['id'] ); ?>"
					data-min-bpm="<?php echo esc_attr( $item['minBpm'] ); ?>"
					data-max-bpm="<?php echo esc_attr( $item['maxBpm'] ); ?>"
				>
					<div class="bpmx-card-head">
						<div>
							<span class="bpmx-range"><?php echo esc_html( $item['range'] ); ?></span>
							<h3 class="bpmx-card-title"><?php echo esc_html( $item['title'] ); ?></h3>
						</div>
						<button
							type="button"
							class="bpmx-beat-btn"
							data-beat-btn="<?php echo esc_attr( $item['id'] ); ?>"
							data-bpm="<?php echo esc_attr( $item['typicalBpm'] ); ?>"
						>
							<span class="bpmx-pulse-dot" aria-hidden="true"></span>
							<span class="bpmx-beat-label">試聽節拍 (<?php echo esc_html( $item['typicalBpm'] ); ?> BPM)</span>
						</button>
					</div>

					<p class="bpmx-mood"><strong>適合氛圍：</strong><?php echo esc_html( $item['mood'] ); ?></p>

					<div class="bpmx-genres">
						<?php foreach ( $item['genres'] as $genre ) : ?>
							<span class="bpmx-genre-pill"><?php echo esc_html( $genre ); ?></span>
						<?php endforeach; ?>
					</div>

					<p class="bpmx-desc"><?php echo esc_html( $item['description'] ); ?></p>

					<div class="bpmx-lang-groups">
						<?php foreach ( $grouped_songs as $lang => $songs ) : ?>
							<?php if ( empty( $songs ) ) { continue; } ?>
							<div class="bpmx-lang-group" data-lang-group="<?php echo esc_attr( $lang ); ?>">
								<p class="bpmx-lang-label"><?php echo esc_html( $lang ); ?>歌曲</p>
								<ul class="bpmx-song-list">
									<?php foreach ( $songs as $song ) : ?>
										<?php
										$query  = urlencode( $song['artist'] . ' ' . $song['title'] );
										$yt_url = 'https://www.youtube.com/results?search_query=' . $query;
										?>
										<li class="bpmx-song-item">
											<div class="bpmx-song-info">
												<span class="bpmx-song-name"><?php echo esc_html( $song['artist'] . ' — ' . $song['title'] ); ?></span>
												<span class="bpmx-song-bpm"><?php echo esc_html( $song['bpm'] ); ?> BPM</span>
												<?php if ( ! empty( $song['note'] ) ) : ?>
													<span class="bpmx-song-note"><?php echo esc_html( $song['note'] ); ?></span>
												<?php endif; ?>
											</div>
											<a
												class="bpmx-yt-btn"
												href="<?php echo esc_url( $yt_url ); ?>"
												target="_blank"
												rel="noopener noreferrer"
											>YouTube 搜尋《<?php echo esc_html( $song['title'] ); ?>》</a>
										</li>
									<?php endforeach; ?>
								</ul>
							</div>
						<?php endforeach; ?>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	</section>
	<?php
	return ob_get_clean();
}
add_shortcode( 'bpm_explorer', 'bpm_explorer_render_shortcode' );
