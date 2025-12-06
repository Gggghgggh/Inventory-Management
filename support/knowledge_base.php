<?php
require_once 'includes/header.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_article'])) {
        // Add new knowledge base article
        $title = $conn->real_escape_string($_POST['title']);
        $content = $conn->real_escape_string($_POST['content']);
        $category = $conn->real_escape_string($_POST['category']);
        $user_id = $_SESSION['user_id'];
        
        $sql = "INSERT INTO knowledge_base_articles (user_id, title, content, category) 
                VALUES ($user_id, '$title', '$content', '$category')";
        
        if ($conn->query($sql)) {
            $success = "Article created successfully!";
        } else {
            $error = "Error creating article: " . $conn->error;
        }
    } elseif (isset($_POST['update_article'])) {
        // Update article
        $article_id = intval($_POST['article_id']);
        $title = $conn->real_escape_string($_POST['title']);
        $content = $conn->real_escape_string($_POST['content']);
        $category = $conn->real_escape_string($_POST['category']);
        
        $sql = "UPDATE knowledge_base_articles SET 
                title = '$title',
                content = '$content',
                category = '$category',
                updated_at = NOW()
                WHERE article_id = $article_id";
        
        if ($conn->query($sql)) {
            $success = "Article updated successfully!";
        } else {
            $error = "Error updating article: " . $conn->error;
        }
    } elseif (isset($_POST['delete_article'])) {
        // Delete article
        $article_id = intval($_POST['article_id']);
        
        $sql = "DELETE FROM knowledge_base_articles WHERE article_id = $article_id";
        
        if ($conn->query($sql)) {
            $success = "Article deleted successfully!";
        } else {
            $error = "Error deleting article: " . $conn->error;
        }
    }
}

// Get search parameters
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? $conn->real_escape_string($_GET['category']) : '';

// Build query with filters
$where_conditions = [];
if (!empty($search)) {
    $where_conditions[] = "(a.title LIKE '%$search%' OR a.content LIKE '%$search%')";
}
if (!empty($category_filter)) {
    $where_conditions[] = "a.category = '$category_filter'";
}
$where_clause = empty($where_conditions) ? '' : 'WHERE ' . implode(' AND ', $where_conditions);

// Get all knowledge base articles
$articles = $conn->query("
    SELECT a.*, u.name as author 
    FROM knowledge_base_articles a
    JOIN users u ON a.user_id = u.id
    $where_clause
    ORDER BY a.updated_at DESC
");

// Get unique categories
$categories = $conn->query("SELECT DISTINCT category FROM knowledge_base_articles ORDER BY category");

// Get article details for view/edit if article_id is provided
$article_details = null;
if (isset($_GET['view_article_id'])) {
    $article_id = intval($_GET['view_article_id']);
    $result = $conn->query("
        SELECT a.*, u.name as author 
        FROM knowledge_base_articles a 
        JOIN users u ON a.user_id = u.id 
        WHERE a.article_id = $article_id
    ");
    $article_details = $result->fetch_assoc();
}
?>

<div class="table-container">
    <div class="table-header">
        <h3>Knowledge Base</h3>
        <button class="btn btn-primary" onclick="showAddModal()">
            <i class="fas fa-plus"></i> New Article
        </button>
    </div>
    
    <?php if (isset($success)): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
    </div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
    </div>
    <?php endif; ?>
    
    <!-- Search and Filter Section -->
    <div class="filter-section">
        <form method="GET" class="filter-form">
            <div class="form-row">
                <div class="form-group">
                    <input type="text" class="form-control" name="search" placeholder="Search articles..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="form-group">
                    <select class="form-control" name="category">
                        <option value="">All Categories</option>
                        <?php while($cat = $categories->fetch_assoc()): ?>
                        <option value="<?php echo htmlspecialchars($cat['category']); ?>" 
                            <?php echo ($category_filter == $cat['category']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['category']); ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Search
                    </button>
                    <?php if (!empty($search) || !empty($category_filter)): ?>
                    <a href="knowledge_base.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Clear
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>
    
    <?php if ($articles->num_rows > 0): ?>
    <table>
        <thead>
            <tr>
                <th>Title</th>
                <th>Category</th>
                <th>Author</th>
                <th>Views</th>
                <th>Last Updated</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($article = $articles->fetch_assoc()): ?>
            <tr>
                <td>
                    <div class="article-title">
                        <strong><?php echo htmlspecialchars($article['title']); ?></strong>
                        <?php if (strlen($article['content']) > 200): ?>
                        <div class="article-preview">
                            <?php echo htmlspecialchars(substr($article['content'], 0, 200)) . '...'; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </td>
                <td>
                    <span class="badge badge-info">
                        <?php echo htmlspecialchars($article['category']); ?>
                    </span>
                </td>
                <td><?php echo htmlspecialchars($article['author']); ?></td>
                <td><?php echo $article['views'] ?? 0; ?></td>
                <td><?php echo date('M d, Y', strtotime($article['updated_at'] ?: $article['created_at'])); ?></td>
                <td>
                    <div class="action-buttons">
                        <button class="btn btn-sm btn-primary" onclick="showDetailsModal(<?php echo $article['article_id']; ?>)">
                            <i class="fas fa-eye"></i> View
                        </button>
                         <!--
                        <button class="btn btn-sm btn-info" onclick="showEditModal(<?php echo $article['article_id']; ?>)">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                         <button class="btn btn-sm btn-danger" onclick="confirmDelete(<?php echo $article['article_id']; ?>, '<?php echo htmlspecialchars(addslashes($article['title'])); ?>')">
                            <i class="fas fa-trash"></i> Delete
                        </button>
                        -->
                    </div>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?>
    <div class="no-data">
        <i class="fas fa-book-open fa-3x"></i>
        <h4>No articles found</h4>
        <p><?php echo (!empty($search) || !empty($category_filter)) ? 'Try adjusting your search criteria.' : 'Get started by creating your first knowledge base article.'; ?></p>
        <?php if (empty($search) && empty($category_filter)): ?>
        <button class="btn btn-primary" onclick="showAddModal()">
            <i class="fas fa-plus"></i> Create First Article
        </button>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<!-- Add Article Modal -->
<div class="modal" id="addModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Create New Article</h3>
            <button class="close-modal" onclick="hideModal('addModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form method="POST" id="addForm">
                <div class="form-group">
                    <label for="title">Title *</label>
                    <input type="text" class="form-control" id="title" name="title" required 
                           placeholder="Enter article title">
                </div>
                <div class="form-group">
                    <label for="category">Category *</label>
                    <input type="text" class="form-control" id="category" name="category" required 
                           placeholder="e.g., Account, Inventory, Sales" list="categorySuggestions">
                    <datalist id="categorySuggestions">
                        <?php 
                        $categories_list = $conn->query("SELECT DISTINCT category FROM knowledge_base_articles ORDER BY category");
                        while($cat = $categories_list->fetch_assoc()): 
                        ?>
                        <option value="<?php echo htmlspecialchars($cat['category']); ?>">
                        <?php endwhile; ?>
                    </datalist>
                </div>
                <div class="form-group">
                    <label for="content">Content *</label>
                    <textarea class="form-control" id="content" name="content" rows="12" required 
                              placeholder="Write your article content here..."></textarea>
                </div>
                <input type="hidden" name="add_article" value="1">
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('addModal')">Cancel</button>
            <button class="btn btn-primary" type="submit" form="addForm">
                <i class="fas fa-save"></i> Create Article
            </button>
        </div>
    </div>
</div>

<!-- Article Details Modal -->
<div class="modal" id="detailsModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="detailsModalTitle">Article Details</h3>
            <button class="close-modal" onclick="hideModal('detailsModal')">&times;</button>
        </div>
        <div class="modal-body" id="articleDetails">
            <?php if ($article_details): ?>
            <div class="article-details">
                <div class="article-meta">
                    <span class="badge badge-info"><?php echo htmlspecialchars($article_details['category']); ?></span>
                    <span class="meta-item"><i class="fas fa-user"></i> <?php echo htmlspecialchars($article_details['author']); ?></span>
                    <span class="meta-item"><i class="fas fa-eye"></i> <?php echo $article_details['views'] ?? 0; ?> views</span>
                    <span class="meta-item"><i class="fas fa-calendar"></i> <?php echo date('M d, Y g:i A', strtotime($article_details['updated_at'] ?: $article_details['created_at'])); ?></span>
                </div>
                <div class="article-content">
                    <?php echo nl2br(htmlspecialchars($article_details['content'])); ?>
                </div>
            </div>
            <?php else: ?>
            <div class="text-center">
                <p>Loading article details...</p>
            </div>
            <?php endif; ?>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('detailsModal')">Close</button>
        </div>
    </div>
</div>

<!-- Edit Article Modal -->
<div class="modal" id="editModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Edit Article</h3>
            <button class="close-modal" onclick="hideModal('editModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form method="POST" id="editForm">
                <input type="hidden" id="edit_article_id" name="article_id">
                <div class="form-group">
                    <label for="edit_title">Title *</label>
                    <input type="text" class="form-control" id="edit_title" name="title" required>
                </div>
                <div class="form-group">
                    <label for="edit_category">Category *</label>
                    <input type="text" class="form-control" id="edit_category" name="category" required 
                           list="categorySuggestionsEdit">
                    <datalist id="categorySuggestionsEdit">
                        <?php 
                        $categories_edit = $conn->query("SELECT DISTINCT category FROM knowledge_base_articles ORDER BY category");
                        while($cat = $categories_edit->fetch_assoc()): 
                        ?>
                        <option value="<?php echo htmlspecialchars($cat['category']); ?>">
                        <?php endwhile; ?>
                    </datalist>
                </div>
                <div class="form-group">
                    <label for="edit_content">Content *</label>
                    <textarea class="form-control" id="edit_content" name="content" rows="12" required></textarea>
                </div>
                <input type="hidden" name="update_article" value="1">
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('editModal')">Cancel</button>
            <button class="btn btn-primary" type="submit" form="editForm">
                <i class="fas fa-save"></i> Update Article
            </button>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal" id="deleteModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Confirm Deletion</h3>
            <button class="close-modal" onclick="hideModal('deleteModal')">&times;</button>
        </div>
        <div class="modal-body">
            <p>Are you sure you want to delete the article "<strong id="deleteArticleTitle"></strong>"?</p>
            <p class="text-danger"><i class="fas fa-exclamation-triangle"></i> This action cannot be undone.</p>
            <form method="POST" id="deleteForm">
                <input type="hidden" id="delete_article_id" name="article_id">
                <input type="hidden" name="delete_article" value="1">
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('deleteModal')">Cancel</button>
            <button class="btn btn-danger" type="submit" form="deleteForm">
                <i class="fas fa-trash"></i> Delete Article
            </button>
        </div>
    </div>
</div>
<style>
    /* Filter Section */
    .filter-section {
        background: #f8f9fa;
        padding: 20px;
        border-radius: 8px;
        margin-bottom: 20px;
        border: 1px solid #e9ecef;
    }
    
    .filter-form .form-row {
        display: flex;
        gap: 15px;
        align-items: end;
    }
    
    .filter-form .form-group {
        flex: 1;
        margin-bottom: 0;
    }
    
    .filter-form .form-group:last-child {
        flex: 0 0 auto;
    }
    
    /* Table Styles */
    .article-title {
        max-width: 300px;
    }
    
    .article-preview {
        font-size: 0.85rem;
        color: #6c757d;
        margin-top: 5px;
        line-height: 1.4;
    }
    
    .action-buttons {
        display: flex;
        gap: 5px;
        flex-wrap: wrap;
    }
    
    /* Article Details */
    .article-details {
        line-height: 1.6;
    }
    
    .article-meta {
        display: flex;
        align-items: center;
        gap: 15px;
        margin-bottom: 20px;
        padding-bottom: 15px;
        border-bottom: 1px solid #e9ecef;
        flex-wrap: wrap;
    }
    
    .meta-item {
        font-size: 0.9rem;
        color: #6c757d;
        display: flex;
        align-items: center;
        gap: 5px;
    }
    
    .article-content {
        font-size: 1rem;
        white-space: pre-line;
    }
    
    /* No Data State */
    .no-data {
        text-align: center;
        padding: 60px 20px;
        color: #6c757d;
    }
    
    .no-data i {
        margin-bottom: 20px;
        color: #dee2e6;
    }
    
    .no-data h4 {
        margin-bottom: 10px;
        color: #495057;
    }
    
    /* Modal Styles */
    .modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5);
        z-index: 1000;
        justify-content: center;
        align-items: center;
    }
    
    .modal-content {
        background: white;
        border-radius: 10px;
        width: 90%;
        max-width: 800px;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
    }
    
    .modal-header {
        padding: 20px;
        border-bottom: 1px solid #e9ecef;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .modal-header h3 {
        margin: 0;
        color: #495057;
    }
    
    .modal-body {
        padding: 20px;
    }
    
    .modal-footer {
        padding: 20px;
        border-top: 1px solid #e9ecef;
        display: flex;
        justify-content: flex-end;
        gap: 10px;
    }
    
    .close-modal {
        background: none;
        border: none;
        font-size: 1.5rem;
        cursor: pointer;
        color: #6c757d;
        padding: 0;
        width: 30px;
        height: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .close-modal:hover {
        color: #495057;
    }
    
    /* Form Styles */
    .form-group {
        margin-bottom: 20px;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: #495057;
    }
    
    .form-control {
        width: 100%;
        padding: 12px 15px;
        border: 1px solid #ced4da;
        border-radius: 6px;
        font-size: 1rem;
        transition: all 0.2s;
        background: #fff;
    }
    
    .form-control:focus {
        border-color: #4361ee;
        outline: none;
        box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
    }
    
    textarea.form-control {
        min-height: 200px;
        resize: vertical;
        font-family: inherit;
        line-height: 1.5;
    }
    
    /* Badges */
    .badge {
        display: inline-block;
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .badge-info {
        background: rgba(23, 162, 184, 0.1);
        color: #17a2b8;
        border: 1px solid rgba(23, 162, 184, 0.2);
    }
    
    /* Buttons */
    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 10px 16px;
        border-radius: 6px;
        font-weight: 500;
        text-decoration: none;
        transition: all 0.2s;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        border: none;
        cursor: pointer;
        font-size: 0.9rem;
        gap: 8px;
    }
    
    .btn-sm {
        padding: 6px 12px;
        font-size: 0.8rem;
    }
    
    .btn-primary {
        background: #4361ee;
        color: white;
    }
    
    .btn-primary:hover {
        background: #3a56d4;
        color: white;
        transform: translateY(-1px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
    }
    
    .btn-secondary {
        background: #6c757d;
        color: white;
    }
    
    .btn-secondary:hover {
        background: #5a6268;
        color: white;
    }
    
    .btn-info {
        background: #17a2b8;
        color: white;
    }
    
    .btn-info:hover {
        background: #138496;
        color: white;
    }
    
    .btn-danger {
        background: #dc3545;
        color: white;
    }
    
    .btn-danger:hover {
        background: #c82333;
        color: white;
    }
    
    /* Alerts */
    .alert {
        padding: 15px 20px;
        border-radius: 6px;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        border-left: 4px solid transparent;
    }
    
    .alert i {
        margin-right: 10px;
        font-size: 1.2rem;
    }
    
    .alert-success {
        background: rgba(40, 167, 69, 0.1);
        color: #28a745;
        border-left-color: #28a745;
    }
    
    .alert-danger {
        background: rgba(220, 53, 69, 0.1);
        color: #dc3545;
        border-left-color: #dc3545;
    }
    
    .text-danger {
        color: #dc3545;
    }
    
    .text-center {
        text-align: center;
    }
</style>

<script>
    // Modal functions
    function showAddModal() {
        document.getElementById('addModal').style.display = 'flex';
        document.getElementById('title').focus();
    }
    
    function showDetailsModal(articleId) {
        window.location.href = 'knowledge_base.php?view_article_id=' + articleId;
    }
    
    function showEditModal(articleId) {
        // Fetch article details and populate edit form
        fetch('get_article_data.php?id=' + articleId)
            .then(response => {
                if (!response.ok) throw new Error('Network response was not ok');
                return response.json();
            })
            .then(data => {
                document.getElementById('edit_article_id').value = articleId;
                document.getElementById('edit_title').value = data.title;
                document.getElementById('edit_category').value = data.category;
                document.getElementById('edit_content').value = data.content;
                document.getElementById('editModal').style.display = 'flex';
                document.getElementById('edit_title').focus();
            })
            .catch(error => {
                console.error('Error fetching article data:', error);
                alert('Error loading article data. Please try again.');
            });
    }
    
    function confirmDelete(articleId, articleTitle) {
        document.getElementById('delete_article_id').value = articleId;
        document.getElementById('deleteArticleTitle').textContent = articleTitle;
        document.getElementById('deleteModal').style.display = 'flex';
    }
    
    function hideModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
        // If closing details modal, remove the URL parameter
        if (modalId === 'detailsModal') {
            if (window.location.href.includes('view_article_id')) {
                window.history.replaceState({}, document.title, window.location.pathname + window.location.search);
            }
        }
    }
    
    // Close modal when clicking outside
    window.onclick = function(event) {
        if (event.target.className === 'modal') {
            event.target.style.display = 'none';
            // If closing details modal, remove the URL parameter
            if (event.target.id === 'detailsModal' && window.location.href.includes('view_article_id')) {
                window.history.replaceState({}, document.title, window.location.pathname + window.location.search);
            }
        }
    }
    
    // Auto-show details modal if article_id is in URL
    document.addEventListener('DOMContentLoaded', function() {
        <?php if (isset($_GET['view_article_id']) && $article_details): ?>
            document.getElementById('detailsModal').style.display = 'flex';
        <?php endif; ?>
        
        // Add character counter for content textarea
        const contentTextarea = document.getElementById('content');
        const editContentTextarea = document.getElementById('edit_content');
        
        if (contentTextarea) {
            contentTextarea.addEventListener('input', updateCharCount);
        }
        if (editContentTextarea) {
            editContentTextarea.addEventListener('input', updateCharCount);
        }
        
        function updateCharCount(e) {
            const textarea = e.target;
            const charCount = textarea.value.length;
            // You can display this count somewhere if needed
            console.log('Character count:', charCount);
        }
    });
</script>

<?php require_once 'includes/footer.php'; ?>