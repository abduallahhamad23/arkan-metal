<?php
defined( 'ABSPATH' ) || exit;
$topics = get_the_terms( get_the_ID(), 'news_topic' );
?>
<article class="am-news">
	<a class="am-news__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
		<?php if ( has_post_thumbnail() ) : ?>
			<?php the_post_thumbnail( 'arkan-card', array( 'loading' => 'lazy', 'alt' => '' ) ); ?>
		<?php endif; ?>
	</a>
	<div class="am-news__body">
		<div class="am-news__meta">
			<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( 'j F Y' ) ); ?></time>
			<?php if ( $topics && ! is_wp_error( $topics ) ) : ?><span><?php echo esc_html( $topics[0]->name ); ?></span><?php endif; ?>
		</div>
		<h3 class="am-news__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
		<p class="am-muted" style="margin:0"><?php echo esc_html( get_the_excerpt() ); ?></p>
	</div>
</article>
