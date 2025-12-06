<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';

if (!isset($_GET['id'])) {
    die("Invalid request");
}

$article_id = intval($_GET['id']);
$article = $conn->query("
    SELECT a.*, u.name as author 
    FROM knowledge_base_articles a
    JOIN users u ON a.user_id = u.id
    WHERE a.article_id = $article_id
")->fetch_assoc();

if (!$article) {
    die("Article not found");
}

if (isset($_GET['edit']) && $_GET['edit'] == 'true') {
    header('Content-Type: application/json');
    echo json_encode([
        'title' => $article['title'],
        'category' => $article['category'],
        'content' => $article['content']
    ]);
    exit;
}
?>

<div class="article-details">
    <div class="article-header">
        <h2><?php echo htmlspecialchars($article['title']); ?></h2>
        <div class="article-meta">
            <span class="badge badge-info">
                <?php echo htmlspecialchars($article['category']); ?>
            </span>
            <span>Created by <?php echo htmlspecialchars($article['author']); ?></span>
            <span>Last updated <?php echo date('M d, Y', strtotime($article['updated_at'])); ?></span>
        </div>
    </div>
    <div class="article-content">
        <?php echo nl2br(htmlspecialchars($article['content'])); ?>
    </div>
</div>

<style>
    .article-details {
        max-width: 800px;
        margin: 0 auto;
    }
    
    .article-header {
        margin-bottom: 20px;
        padding-bottom: 15px;
        border-bottom: 1px solid var(--light-gray);
    }
    
    .article-header h2 {
        margin: 0 0 10px 0;
        color: var(--dark);
    }
    
    .article-meta {
        display: flex;
        gap: 15px;
        align-items: center;
        font-size: 0.9rem;
        color: var(--gray);
    }
    
    .article-content {
        line-height: 1.6;
        font-size: 1rem;
    }
</style>