<?php

class Nguon_avdbapi_crawler
{
    private $plugin_name;
    private $version;

    public $CRAWL_IMAGE = 1;

    public function __construct($plugin_name, $version)
    {
        $this->plugin_name = $plugin_name;
        $this->version = $version;
    }

    public function enqueue_scripts()
    {
        wp_enqueue_script($this->plugin_name . 'mainjs', plugin_dir_url(__FILE__) . 'js/main.js', array('jquery'), $this->version, false);
        wp_enqueue_script($this->plugin_name . 'bootstrapjs', plugin_dir_url(__FILE__) . 'js/bootstrap.bundle.min.js', array(), $this->version, false);
    }

    public function enqueue_styles()
    {
        wp_enqueue_style($this->plugin_name, plugin_dir_url(__FILE__) . 'css/nguonc.css', array(), $this->version, 'all');
    }

    private function curl($url)
    {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_USERAGENT, 'VideoClub API Crawler/2.0.0');
        
        $response = curl_exec($ch);
        
        if (curl_errno($ch)) {
            $error = curl_error($ch);
            curl_close($ch);
            return json_encode(['error' => 'cURL Error: ' . $error]);
        }
        
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($http_code !== 200) {
            return json_encode(['error' => 'HTTP Error: ' . $http_code]);
        }
        
        return $response;
    }

    public function avdbapi_crawler_api()
    {
        if (!isset($_POST['api'])) {
            echo json_encode(['code' => 999, 'message' => 'Missing API parameter']);
            wp_die();
        }
        $url = $_POST['api'];
        $url = strpos($url, '?') === false ? $url . '?' : $url . '&';
        $latest_url = $url . http_build_query(['pg' => 1]);
        $latest_response = $this->curl($latest_url);
        
        // Check if response contains cURL error
        $curl_error_check = json_decode($latest_response, true);
        if (is_array($curl_error_check) && isset($curl_error_check['error'])) {
            echo json_encode(['code' => 999, 'message' => $curl_error_check['error']]);
            wp_die();
        }
        
        $latest_data = json_decode($latest_response);
        if (!$latest_data) {
            $error_msg = 'Failed to decode API response';
            if (json_last_error() !== JSON_ERROR_NONE) {
                $error_msg .= ': ' . json_last_error_msg();
            }
            if (empty($latest_response)) {
                $error_msg .= ' (Empty response)';
            } else {
                $error_msg .= ' (Response: ' . substr($latest_response, 0, 200) . '...)';
            }
            echo json_encode(['code' => 999, 'message' => $error_msg]);
            wp_die();
        }
        $page_array = array(
            'code' => 1,
            'last_page' => $latest_data->pagecount ?? 0,
            'per_page' => $latest_data->limit ?? 0,
            'total' => $latest_data->pagecount ?? 0,
            'full_list_page' => range(1, $latest_data->pagecount ?? 1),
            'latest_list_page' => range(1, $latest_data->pagecount ?? 1),
        );
        echo json_encode($page_array);
        wp_die();
    }

    public function avdbapi_get_movies_page()
    {
        try {
            if (!isset($_POST['api']) || !isset($_POST['param'])) {
                echo json_encode(['code' => 999, 'message' => 'Missing required parameters']);
                wp_die();
            }
            $url = $_POST['api'];
            $params = $_POST['param'];
            $url = strpos($url, '?') === false ? $url . '?' : $url . '&';
            $response = $this->curl($url . $params);
            if (empty($response)) {
                echo json_encode(['code' => 999, 'message' => 'Empty response from API']);
                wp_die();
            }
            $data = json_decode($response);
            if (!$data) {
                $json_error = json_last_error_msg();
                echo json_encode(['code' => 999, 'message' => 'Invalid JSON response: ' . $json_error, 'response' => substr($response, 0, 200)]);
                wp_die();
            }
            if (!isset($data->list)) {
                echo json_encode(['code' => 999, 'message' => 'Missing required field: list']);
                wp_die();
            }
            $page_array = array(
                'code' => 1,
                'movies' => $data->list,
            );
            echo json_encode($page_array);
            wp_die();
        } catch (\Throwable $th) {
            echo json_encode(['code' => 999, 'message' => $th->getMessage()]);
            wp_die();
        }
    }

    public function avdbapi_crawl_by_id()
    {
        try {
            if (!isset($_POST['av']) || !isset($_POST['crawl_image'])) {
                echo json_encode(['code' => 999, 'message' => 'Missing required parameters']);
                wp_die();
            }
            wp_cache_flush();
            $av = $_POST['av'];
            $this->CRAWL_IMAGE = $_POST['crawl_image'];
            $av_clean = $av;
            $av_clean = str_replace('"', '"', $av_clean);
            $av_clean = stripslashes($av_clean);
            $data = json_decode($av_clean, true);
            if (!$data) {
                $data_obj = json_decode($av_clean, false);
                if ($data_obj) {
                    $data = json_decode(json_encode($data_obj), true);
                }
            }
            if (!$data) {
                $av_clean = mb_convert_encoding($av_clean, 'UTF-8', 'ISO-8859-1');
                $data = json_decode($av_clean, true);
            }
            if (!$data || !isset($data['id']) || !isset($data['type_name'])) {
                echo json_encode([
                    'code' => 999, 
                    'message' => 'The JSON model is not right, does not support collection', 
                    'data' => $data, 
                    'av' => $_POST['av'],
                    'av_clean' => $av_clean,
                    'json_error' => json_last_error_msg()
                ]);
                die();
            }
            
            // Only check for name and ensure we have some video content
            if (empty($data['name'])) {
                echo json_encode([
                    'code' => 999,
                    'message' => 'Missing movie name',
                    'data' => $data
                ]);
                die();
            }
            
            // Set default values for missing fields
            if (empty($data['slug'])) {
                $data['slug'] = sanitize_title($data['name']);
            }
            if (empty($data['description'])) {
                $data['description'] = $data['name'];
            }
            if (empty($data['category'])) {
                $data['category'] = array($data['type_name']);
            }
            if (empty($data['actor'])) {
                $data['actor'] = array();
            }
            
            $movie_data = $data;
            $args = array(
                'name' => $data["slug"],
                'post_type' => 'post',
                'post_status' => 'publish',
                'posts_per_page' => 1
            );
            $my_posts = get_posts($args);
            $existing_post_id = null;
            if ($my_posts) {
                $existing_post_id = $my_posts[0]->ID;
            }
            
            $processed_episodes = 0;
            $total_episodes = 0;
            
            if (isset($movie_data["episodes"]) && isset($movie_data["episodes"]["server_data"])) {
                $episode_count = count($movie_data["episodes"]["server_data"]);
                $total_episodes = $episode_count;
                foreach ($movie_data["episodes"]["server_data"] as $key => $val) {
                    $result = $this->insert_movie($movie_data, $key, $val, $existing_post_id);
                    if ($result) {
                        $processed_episodes++;
                    }
                }
            } else {
                // Try alternative episode structures
                $episode_found = false;
                
                // Check for direct link_embed
                if (isset($movie_data['link_embed']) && !empty($movie_data['link_embed'])) {
                    $episode_data = array('link_embed' => $movie_data['link_embed']);
                    $result = $this->insert_movie($movie_data, 'Full', $episode_data, $existing_post_id);
                    if ($result) {
                        $processed_episodes++;
                        $total_episodes = 1;
                        $episode_found = true;
                    }
                }
                
                // Check for episode_list
                if (!$episode_found && isset($movie_data['episode_list']) && is_array($movie_data['episode_list'])) {
                    $total_episodes = count($movie_data['episode_list']);
                    foreach ($movie_data['episode_list'] as $episode) {
                        if (isset($episode['link_embed']) && !empty($episode['link_embed'])) {
                            $result = $this->insert_movie($movie_data, $episode['name'] ?? 'Full', $episode, $existing_post_id);
                            if ($result) {
                                $processed_episodes++;
                            }
                        }
                    }
                    if ($processed_episodes > 0) {
                        $episode_found = true;
                    }
                }
                
                if (!$episode_found) {
                    echo json_encode([
                        'code' => 999,
                        'message' => 'No video links found in movie data',
                        'data' => $movie_data
                    ]);
                    wp_die();
                }
            }
            
            if ($processed_episodes == 0) {
                echo json_encode([
                    'code' => 999,
                    'message' => 'No episodes were successfully processed',
                    'data' => $movie_data
                ]);
                wp_die();
            }
            
            $action_type = $existing_post_id ? 'updated' : 'created';
            $result = array(
                'code' => 1,
                'message' => $movie_data['slug'] . ' : Successfully ' . $action_type . ' (' . $processed_episodes . '/' . $total_episodes . ' episodes).',
                'data' => $movie_data,
                'processed_episodes' => $processed_episodes,
                'total_episodes' => $total_episodes
            );
            echo json_encode($result);
            wp_die();
        } catch (\Throwable $th) {
            echo json_encode([
                'code' => 999,
                'message' => $th->getMessage(),
                'data' => isset($movie_data) ? $movie_data : null
            ]);
            wp_die();
        }
    }

    public function avdbapi_crawl_by_id_cron($movie_data, $force_update = false)
    {
        try {
            if (!$movie_data || !isset($movie_data['id']) || !isset($movie_data['type_name'])) {
                return false;
            }
            wp_cache_flush();
            $data = $movie_data;
            $fields_to_array = ['category', 'actor', 'tag', 'director'];
            foreach ($fields_to_array as $field) {
                if (isset($data[$field]) && !is_array($data[$field])) {
                    if (is_string($data[$field]) && strlen(trim($data[$field])) > 0) {
                        $data[$field] = array_map('trim', preg_split('/[,|\/]/', $data[$field]));
                    } else {
                        $data[$field] = [];
                    }
                }
            }
            if (empty($data['link_embed'])) {
                if (isset($data['episodes']['server_data']) && is_array($data['episodes']['server_data'])) {
                    foreach ($data['episodes']['server_data'] as $ep) {
                        if (isset($ep['link_embed']) && !empty($ep['link_embed'])) {
                            $data['link_embed'] = $ep['link_embed'];
                            break;
                        }
                    }
                } elseif (isset($data['episodes']['server_data']['Full']['link_embed'])) {
                    $data['link_embed'] = $data['episodes']['server_data']['Full']['link_embed'];
                }
            }
            $required_fields = ['id', 'type_name', 'name', 'slug', 'description'];
            foreach ($required_fields as $field) {
                if (empty($data[$field])) {
                    if (defined('WP_DEBUG') && WP_DEBUG) {
                        error_log('Adult API Crawler: Skipped movie in cron due to missing field: ' . $field . ' | Data: ' . print_r($data, true));
                    }
                    return false;
                }
            }
            $required_fields = ['name', 'slug', 'description', 'category', 'actor'];
            $missing_fields = [];
            foreach ($required_fields as $field) {
                if (!isset($data[$field])) {
                    $missing_fields[] = $field;
                }
            }
            if (!empty($missing_fields)) {
                echo json_encode([
                    'code' => 999,
                    'message' => 'Missing required fields: ' . implode(', ', $missing_fields),
                    'data' => $data
                ]);
                die();
            }
            $movie_data = $data;
            $args = array(
                'name' => $data["slug"],
                'post_type' => 'post',
                'post_status' => 'publish',
                'posts_per_page' => 1
            );
            $my_posts = get_posts($args);
            $existing_post_id = null;
            if($my_posts){
                $existing_post_id = $my_posts[0]->ID;
            }
            if (!$force_update && $existing_post_id) {
                return false;
            }
            $episodes = array();
            if (isset($data['episode_list']) && is_array($data['episode_list'])) {
                $episodes = $data['episode_list'];
            } elseif (isset($data['episodes']['server_data']) && is_array($data['episodes']['server_data'])) {
                foreach ($data['episodes']['server_data'] as $ep_name => $ep) {
                    $episodes[] = array(
                        'name' => $ep_name,
                        'link_embed' => isset($ep['link_embed']) ? $ep['link_embed'] : ''
                    );
                }
            } else {
                $episodes = array(array(
                    'name' => 'Full',
                    'link_embed' => $data['link_embed'] ?? ''
                ));
            }
            $processed_count = 0;
            foreach ($episodes as $episode) {
                if (empty($episode['link_embed'])) {
                    if (defined('WP_DEBUG') && WP_DEBUG) {
                        error_log('Adult API Crawler: Skipped episode in cron due to missing link_embed. Data: ' . print_r($episode, true));
                    }
                    continue;
                }
                $episode_name = $episode['name'] ?? 'Full';
                $post_id = $this->insert_movie($data, $episode_name, $episode, $existing_post_id);
                if ($post_id) {
                    $processed_count++;
                }
            }
            return $processed_count > 0;
        } catch (\Throwable $th) {
            return false;
        }
    }

    private function insert_movie($data, $name, $episode, $existing_post_id = null)
    {
        if (get_transient('avdbapi_cronjob_hard_stop')) {
            return null;
        }
        
        // Only check for basic required fields
        if (empty($data['id']) || empty($data['type_name']) || empty($data['name'])) {
            return null;
        }
        
        if (empty($episode['link_embed'])) {
            return null;
        }
        
        $addition_title = "";
        $addition_slug = "";
        if ($name != "Full"){
            $addition_title = " - EP " . $name;
            $addition_slug = "-" . $name;
        }
        $post_id = null;
        if ($existing_post_id) {
            $post_id = $existing_post_id;
        } else {
            $args = array(
                'name' => $data['slug'].$addition_slug,
                'post_type' => 'post',
                'post_status' => 'publish',
                'posts_per_page' => 1
            );
            $my_posts = get_posts($args);
            if($my_posts){
                $post_id = $my_posts[0]->ID;
            }
        }
        
        // Prepare post data
        $post_data = array(
            'post_title' => $data['name'] . $addition_title,
            'post_content' => $data['description'],
            'post_name' => $data['slug'].$addition_slug,
            'post_status' => 'publish',
            'comment_status' => 'open',
            'ping_status' => 'open',
            'post_author' => get_current_user_id(),
            'post_type' => "post",
        );
        
        // Check if we need to update existing post
        if ($post_id) {
            $existing_post = get_post($post_id);
            if ($existing_post) {
                $needs_update = false;
                if ($existing_post->post_title !== $post_data['post_title']) {
                    $needs_update = true;
                }
                if ($existing_post->post_content !== $post_data['post_content']) {
                    $needs_update = true;
                }
                if ($existing_post->post_name !== $post_data['post_name']) {
                    $needs_update = true;
                }
                
                if (!$needs_update) {
                    return $post_id;
                }
                
                $post_data['ID'] = $post_id;
            }
        }
        
        // Insert or update the post
        if ($post_id) {
            $post_id = wp_update_post($post_data);
        } else {
            $post_id = wp_insert_post($post_data);
        }
        
        if (!$post_id || is_wp_error($post_id)) {
            return null;
        }
        
        // Set post format
        set_post_format($post_id, 'video');
        
        // Set categories
        $categories_id = [];
        if (!category_exists($data['type_name']) && $data['type_name'] !== '') {
            wp_create_category($data['type_name']);
        }
        $categories_id[] = get_cat_ID($data['type_name']);
        if (isset($data['category']) && is_array($data['category'])) {
            foreach ($data['category'] as $category) {
                if (!category_exists($category) && $category !== '') {
                    wp_create_category($category);
                }
                $categories_id[] = get_cat_ID($category);
            }
        }
        wp_set_post_categories($post_id, $categories_id);
        
        // Set actors
        if (isset($data['actor']) && is_array($data['actor'])) {
            $normalized_actors = array();
            foreach ($data['actor'] as $actor) {
                $actor = trim($actor);
                if (!empty($actor)) {
                    $actor = ucwords(strtolower($actor));
                    $actor = preg_replace('/\s+/', ' ', $actor);
                    $normalized_actors[] = $actor;
                }
            }
            if (!empty($normalized_actors)) {
                $actor_ids = array();
                foreach ($normalized_actors as $actor) {
                    $term = term_exists($actor, 'toro_pornstar');
                    if (!$term) {
                        $term = wp_insert_term($actor, 'toro_pornstar');
                    }
                    if (is_array($term) && isset($term['term_id'])) {
                        $actor_ids[] = $term['term_id'];
                    } elseif (is_numeric($term)) {
                        $actor_ids[] = $term;
                    } elseif (is_array($term) && isset($term['term_taxonomy_id'])) {
                        $actor_ids[] = $term['term_taxonomy_id'];
                    }
                }
                if (!empty($actor_ids)) {
                    wp_set_post_terms($post_id, $actor_ids, 'toro_pornstar', false);
                }
            }
        }
        
        // Handle poster image
        if (isset($data['poster_url']) && $this->CRAWL_IMAGE != 0) {
            $results = $this->save_images($data['poster_url']);
            if ($results !== false) {
                $attachment = array(
                    'guid' => $results['url'],
                    'post_mime_type' => $results['type'],
                    'post_title' => preg_replace('/\.[^.]+$/', '', basename($results['file'])),
                    'post_content' => '',
                    'post_status' => 'inherit'
                );
                $attach_id = wp_insert_attachment($attachment, $results['file'], $post_id);
                set_post_thumbnail($post_id, $attach_id);
                $data['poster_url'] = $results['url'];
                update_post_meta($post_id, 'eroz_meta_src', $results['url']);
            }
        } else if (isset($data['poster_url'])) {
            update_post_meta($post_id, 'eroz_meta_src', $data['poster_url']);
        }
        
        // Set tags
        $auto_tags = array();
        if (isset($data['tag'])) {
            if (is_array($data['tag'])) {
                $auto_tags = array_merge($auto_tags, $data['tag']);
            } elseif (!empty($data['tag'])) {
                $auto_tags = array_merge($auto_tags, array_map('trim', explode(',', $data['tag'])));
            }
        }
        if (isset($data['category']) && is_array($data['category'])) {
            $auto_tags = array_merge($auto_tags, $data['category']);
        }
        if (isset($data['director']) && is_array($data['director'])) {
            $auto_tags = array_merge($auto_tags, $data['director']);
        }
        if (isset($data['year']) && !empty($data['year'])) {
            $auto_tags[] = $data['year'];
        }
        $auto_tags = array_unique(array_filter(array_map('trim', $auto_tags)));
        if (!empty($auto_tags)) {
            wp_set_post_terms($post_id, $auto_tags, 'post_tag', false);
        }
        
        // Set video embed
        if (isset($episode['link_embed'])) {
            $iframe = '<iframe src="' . $episode['link_embed'] . '" frameborder="0" scrolling="no" width="960" height="720" allowfullscreen></iframe>';
            update_post_meta($post_id, 'embed', $iframe);
            update_post_meta($post_id, 'link_embed', $episode['link_embed']);
        }
        
        // Set additional meta fields for Eroz theme compatibility
        if (isset($data['original_name']) && !empty($data['original_name'])) {
            update_post_meta($post_id, 'original_name_1', $data['original_name']);
        } elseif (isset($data['origin_name']) && !empty($data['origin_name'])) {
            update_post_meta($post_id, 'original_name_1', $data['origin_name']);
        }
        if (isset($data['movie_code']) && !empty($data['movie_code'])) {
            update_post_meta($post_id, 'movie_code_1', $data['movie_code']);
        }
        if (isset($data['duration']) && !empty($data['duration'])) {
            if (is_numeric($data['duration']) && strpos($data['duration'], '<iframe') === false) {
                update_post_meta($post_id, 'duration', $data['duration']);
            }
        }
        if (isset($data['description']) && !empty($data['description'])) {
            update_post_meta($post_id, 'eroz_post_desc', $data['description']);
        }
        if (isset($data['trailer_url']) && !empty($data['trailer_url'])) {
            update_post_meta($post_id, 'trailer_url', $data['trailer_url']);
        }
        
        // Set VideoClub theme metabox fields
        // Duration
        if (isset($data['duration']) && !empty($data['duration'])) {
            if (is_numeric($data['duration']) && strpos($data['duration'], '<iframe') === false) {
                update_post_meta($post_id, 'videoclub_duration', $data['duration']);
            }
        }
        
        // Video Embed - Check multiple sources
        $embed_code = '';
        
        // Check episode link_embed
        if (isset($episode['link_embed']) && !empty($episode['link_embed'])) {
            $embed_code = $episode['link_embed'];
        }
        // Check data link_embed
        elseif (isset($data['link_embed']) && !empty($data['link_embed'])) {
            $embed_code = $data['link_embed'];
        }
        // Check data embed_url
        elseif (isset($data['embed_url']) && !empty($data['embed_url'])) {
            $embed_code = $data['embed_url'];
        }
        // Check data video_embed
        elseif (isset($data['video_embed']) && !empty($data['video_embed'])) {
            $embed_code = $data['video_embed'];
        }
        // Check episodes.server_data structure
        elseif (isset($data['episodes']['server_data']) && is_array($data['episodes']['server_data'])) {
            foreach ($data['episodes']['server_data'] as $server => $server_data) {
                if (isset($server_data['link_embed']) && !empty($server_data['link_embed'])) {
                    $embed_code = $server_data['link_embed'];
                    break;
                }
            }
        }
        
        // If we found an embed code, create iframe
        if (!empty($embed_code)) {
            // Check if it's already an iframe
            if (strpos($embed_code, '<iframe') !== false) {
                update_post_meta($post_id, 'videoclub_video_embed', $embed_code);
            } else {
                // Create iframe from URL
                $iframe = '<iframe src="' . esc_url($embed_code) . '" frameborder="0" scrolling="no" width="960" height="720" allowfullscreen></iframe>';
                update_post_meta($post_id, 'videoclub_video_embed', $iframe);
            }
        }
        
        // Original Name
        if (isset($data['original_name']) && !empty($data['original_name'])) {
            update_post_meta($post_id, 'videoclub_original_name', $data['original_name']);
        } elseif (isset($data['origin_name']) && !empty($data['origin_name'])) {
            update_post_meta($post_id, 'videoclub_original_name', $data['origin_name']);
        }
        
        // Description
        if (isset($data['description']) && !empty($data['description'])) {
            update_post_meta($post_id, 'videoclub_description', $data['description']);
        }
        
        // Download Link (if available in API)
        if (isset($data['download_url']) && !empty($data['download_url'])) {
            update_post_meta($post_id, 'videoclub_download_link', $data['download_url']);
        } elseif (isset($data['download_link']) && !empty($data['download_link'])) {
            update_post_meta($post_id, 'videoclub_download_link', $data['download_link']);
        }
        
        // Movie Codes
        if (isset($data['movie_code']) && !empty($data['movie_code'])) {
            update_post_meta($post_id, 'videoclub_movie_code_1', $data['movie_code']);
        }
        if (isset($data['movie_code_2']) && !empty($data['movie_code_2'])) {
            update_post_meta($post_id, 'videoclub_movie_code_2', $data['movie_code_2']);
        }
        if (isset($data['movie_code_3']) && !empty($data['movie_code_3'])) {
            update_post_meta($post_id, 'videoclub_movie_code_3', $data['movie_code_3']);
        }
        
        // Video Trailer
        if (isset($data['trailer_url']) && !empty($data['trailer_url'])) {
            update_post_meta($post_id, 'videoclub_video_trailer', $data['trailer_url']);
        }
        
        // Pornstars for VideoClub - Use the same data as Eroz but also add as tags
        if (isset($data['actor']) && is_array($data['actor']) && !empty($data['actor'])) {
            $pornstar_names = implode(', ', $data['actor']);
            update_post_meta($post_id, 'videoclub_pornstars', $pornstar_names);
            
            // Add pornstars as WordPress tags for VideoClub theme
            $normalized_actors = array();
            foreach ($data['actor'] as $actor) {
                $actor = trim($actor);
                if (!empty($actor)) {
                    $actor = ucwords(strtolower($actor));
                    $actor = preg_replace('/\s+/', ' ', $actor);
                    $normalized_actors[] = $actor;
                }
            }
            if (!empty($normalized_actors)) {
                // Add as WordPress tags (append to existing tags)
                wp_set_post_tags($post_id, $normalized_actors, true);
            }
        } elseif (isset($data['pornstars']) && !empty($data['pornstars'])) {
            if (is_array($data['pornstars'])) {
                $pornstar_names = implode(', ', $data['pornstars']);
                wp_set_post_tags($post_id, $data['pornstars'], true);
            } else {
                $pornstar_names = $data['pornstars'];
                wp_set_post_tags($post_id, array($data['pornstars']), true);
            }
            update_post_meta($post_id, 'videoclub_pornstars', $pornstar_names);
        } elseif (isset($data['actors']) && !empty($data['actors'])) {
            if (is_array($data['actors'])) {
                $pornstar_names = implode(', ', $data['actors']);
                wp_set_post_tags($post_id, $data['actors'], true);
            } else {
                $pornstar_names = $data['actors'];
                wp_set_post_tags($post_id, array($data['actors']), true);
            }
            update_post_meta($post_id, 'videoclub_pornstars', $pornstar_names);
        }
        
        // Image URL
        if (isset($data['poster_url']) && !empty($data['poster_url'])) {
            update_post_meta($post_id, 'videoclub_image_url', $data['poster_url']);
        }
        
        return $post_id;
    }

    public function save_images($image_url)
    {
        require_once (ABSPATH . "wp-admin/includes/file.php");
        $temp_file = download_url($image_url, 300);
        if (!is_wp_error($temp_file)) {
            $mime_extensions = array(
                'jpg' => 'image/jpg',
                'jpeg' => 'image/jpeg',
                'gif' => 'image/gif',
                'png' => 'image/png',
                'webp' => 'image/webp',
            );
            $file = array(
                'name' => basename($image_url),
                'type' => $mime_extensions[pathinfo($image_url, PATHINFO_EXTENSION)],
                'tmp_name' => $temp_file,
                'error' => 0,
                'size' => filesize($temp_file),
            );
            $overrides = array(
                'test_form' => false,
                'test_size' => true,
            );
            $results = wp_handle_sideload($file, $overrides);
            unlink($temp_file);
            if (!empty($results['error'])) {
                return false;
            } else {
                return $results;
            }
        }
    }

    private function format_text($string)
    {
        $string = str_replace(array('/', '，', '|', '、', ',,,'), ',', $string);
        $arr = explode(',', sanitize_text_field($string));
        foreach ($arr as &$item) {
            $item = ucwords(trim($item));
        }
        return $arr;
    }

    private function filter_tags($rs)
    {
        $rex = array('{:', '<script', '<iframe', '<frameset', '<object', 'onerror');
        if (is_array($rs)) {
            foreach ($rs as $k2 => $v2) {
                if (!is_numeric($v2)) {
                    $rs[$k2] = str_ireplace($rex, '*', $rs[$k2]);
                }
            }
        } else {
            if (!is_numeric($rs)) {
                $rs = str_ireplace($rex, '*', $rs);
            }
        }
        return $rs;
    }

    public function avdbapi_search_crawled_movies()
    {
        try {
            if (!isset($_POST['search_term'])) {
                echo json_encode(['code' => 999, 'message' => 'Missing search term']);
                wp_die();
            }
            
            $search_term = sanitize_text_field($_POST['search_term']);
            
            // Search in post titles, content, and meta fields
            $args = array(
                'post_type' => 'post',
                'post_status' => 'publish',
                'posts_per_page' => 50,
                'meta_query' => array(
                    'relation' => 'OR',
                    array(
                        'key' => 'movie_code_1',
                        'value' => $search_term,
                        'compare' => 'LIKE'
                    ),
                    array(
                        'key' => 'original_name_1',
                        'value' => $search_term,
                        'compare' => 'LIKE'
                    ),
                    array(
                        'key' => 'link_embed',
                        'value' => $search_term,
                        'compare' => 'LIKE'
                    )
                )
            );
            
            $posts = get_posts($args);
            
            // If no results from meta query, try title/content search
            if (empty($posts)) {
                $args = array(
                    'post_type' => 'post',
                    'post_status' => 'publish',
                    'posts_per_page' => 50,
                    's' => $search_term
                );
                $posts = get_posts($args);
            }
            
            $results = array();
            
            foreach ($posts as $post) {
                $movie_code = get_post_meta($post->ID, 'movie_code_1', true);
                $original_name = get_post_meta($post->ID, 'original_name_1', true);
                $link_embed = get_post_meta($post->ID, 'link_embed', true);
                $duration = get_post_meta($post->ID, 'duration', true);
                
                // Only include posts that have video-related meta data
                if (!empty($movie_code) || !empty($original_name) || !empty($link_embed)) {
                    $results[] = array(
                        'post_id' => $post->ID,
                        'title' => $post->post_title,
                        'slug' => $post->post_name,
                        'movie_code' => $movie_code,
                        'original_name' => $original_name,
                        'link_embed' => $link_embed,
                        'duration' => $duration,
                        'url' => get_permalink($post->ID),
                        'edit_url' => get_edit_post_link($post->ID, 'raw'),
                        'created_date' => $post->post_date
                    );
                }
            }
            
            echo json_encode([
                'code' => 1,
                'message' => 'Found ' . count($results) . ' movies',
                'data' => $results
            ]);
            wp_die();
            
        } catch (\Throwable $th) {
            echo json_encode(['code' => 999, 'message' => $th->getMessage()]);
            wp_die();
        }
    }

    public function avdbapi_get_movie_details()
    {
        try {
            if (!isset($_POST['movie_id'])) {
                echo json_encode(['code' => 999, 'message' => 'Missing movie ID']);
                wp_die();
            }
            
            $movie_id = sanitize_text_field($_POST['movie_id']);
            
            // Search for the movie by various criteria
            $args = array(
                'post_type' => 'post',
                'post_status' => 'publish',
                'posts_per_page' => 1,
                'meta_query' => array(
                    'relation' => 'OR',
                    array(
                        'key' => 'movie_code_1',
                        'value' => $movie_id,
                        'compare' => '='
                    ),
                    array(
                        'key' => 'original_name_1',
                        'value' => $movie_id,
                        'compare' => '='
                    )
                )
            );
            
            $posts = get_posts($args);
            
            if (empty($posts)) {
                echo json_encode([
                    'code' => 999,
                    'message' => 'Movie not found in database',
                    'search_term' => $movie_id
                ]);
                wp_die();
            }
            
            $post = $posts[0];
            $movie_code = get_post_meta($post->ID, 'movie_code_1', true);
            $original_name = get_post_meta($post->ID, 'original_name_1', true);
            $link_embed = get_post_meta($post->ID, 'link_embed', true);
            $embed = get_post_meta($post->ID, 'embed', true);
            $duration = get_post_meta($post->ID, 'duration', true);
            $trailer_url = get_post_meta($post->ID, 'trailer_url', true);
            
            $result = array(
                'post_id' => $post->ID,
                'title' => $post->post_title,
                'slug' => $post->post_name,
                'content' => $post->post_content,
                'movie_code' => $movie_code,
                'original_name' => $original_name,
                'link_embed' => $link_embed,
                'embed' => $embed,
                'duration' => $duration,
                'trailer_url' => $trailer_url,
                'url' => get_permalink($post->ID),
                'edit_url' => get_edit_post_link($post->ID, 'raw'),
                'created_date' => $post->post_date,
                'modified_date' => $post->post_modified
            );
            
            echo json_encode([
                'code' => 1,
                'message' => 'Movie found successfully',
                'data' => $result
            ]);
            wp_die();
            
        } catch (\Throwable $th) {
            echo json_encode(['code' => 999, 'message' => $th->getMessage()]);
            wp_die();
        }
    }

}
