<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$USER_ID = $_SESSION['user_id'];
?>
<!DOCTYPE html>
<html>
<head>
    <title>Mini Facebook</title>
    <style>
        body {
            margin: 0;
            background: #f0f2f5;
            font-family: Arial, sans-serif;
        }
        .navbar {
            background: white;
            padding: 10px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .navbar .left {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .navbar .left img {
            height: 40px;
            cursor: pointer;
        }
        .navbar .left input[type="text"] {
            padding: 8px;
            border-radius: 20px;
            border: 1px solid #ccc;
        }
        .navbar .center {
            display: flex;
            gap: 30px;
        }
        .navbar .center div {
            cursor: pointer;
            font-weight: bold;
        }
        .navbar .right img {
            height: 36px;
            border-radius: 50%;
            cursor: pointer;
        }
        .container {
            max-width: 600px;
            margin: 20px auto;
        }
        .post-box {
            background: white;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .post-box textarea {
            width: 100%;
            padding: 1px;
            resize: none;
        }
        .post-box input[type="file"] {
            margin-top: 10px;
        }
        .post-box button {
            margin-top: 10px;
            background: #1877f2;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 5px;
            cursor: pointer;
        }
        .feed{
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        .post {
            background: white;
            padding: 15px;
            border-radius: 10px;
        }
        .post video, .post img {
            max-width: 100%;
            margin-top: 10px;
        }
        .post .like-comment {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }
        .post .like-comment button {
            padding: 5px 10px;
            background: #e4e6eb;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
    </style>
</head>
<body>

<div class="navbar">
    <div class="left">
        <img src="https://www.facebook.com/images/fb_icon_325x325.png" width="40" onclick="location.reload()">
        <input type="text" placeholder="Search Facebook">
    </div>
    <div class="center">
        <div onclick="showTab('home')">Home</div>
        <div onclick="showTab('friends')">Friends</div>
        <div onclick="showTab('images')">Images</div>
        <div onclick="showTab('videos')">Videos</div>
        <div onclick="showTab('myposts')">MyPosts</div>
    </div>
    <div class="right">
    <img src="https://cdn-icons-png.flaticon.com/512/847/847969.png" onclick="toggleUserDropdown()">

    </div>
</div>

<!-- User Dropdown -->
<div id="userDropdown" style="position:fixed; top:60px; right:20px; background:#fff; border-radius:10px; padding:15px; box-shadow:0 0 10px rgba(0,0,0,0.1); display:none; z-index:200;">
    <p><strong>User Name:</strong> <?php echo $_SESSION['full_name']; ?></p>
    <p><strong>Data Of Birth:</strong> <?php echo $_SESSION['dob']; ?></p>
    <p><strong>Gender:</strong> <?php echo $_SESSION['gender']; ?></p>
    <p><strong>Mail Id:</strong> <?php echo $_SESSION['email']; ?></p>
    <button onclick="logout()" style="background:red; color:white; padding:5px 10px; border:none; border-radius:5px;">Logout</button>
</div>

<div class="container" id="home-tab" style="display:block;">
<div class="post-box">
        <h3>Create Post</h3>
        <form id="postForm">
            <textarea name="content" rows="4" placeholder="What's on your mind?"></textarea><br>
            <input type="file" name="media" accept="image/*,video/*"><br>
            <button type="submit">Post</button>
        </form>
    </div>
  <div class="feed" id="feed_home"></div>
</div>

<div class="container" id="images-tab" style="display:none;">
  <div class="feed" id="feed_image"></div>
</div>

<div class="container" id="videos-tab" style="display:none;">
  <div class="feed" id="feed_video"></div>
</div>

<div class="container" id="friends-tab" style="display:none;">
  <h3>Friends Feature Coming Soon</h3>
</div>
<div class="container" id="myposts-tab" style="display:none;">
  <div class="feed" id="feed_myposts"></div>
</div>

<script>
const USER_ID = "<?php echo $_SESSION['user_id']; ?>";
function showTab(tab) {
    const tabs = ['home', 'images', 'videos', 'friends','myposts'];
    tabs.forEach(t => {
        document.getElementById(`${t}-tab`).style.display = (t === tab) ? 'block' : 'none';
    });

    if (tab === 'home') loadFeed();
    if (tab === 'images') loadFilteredFeed('image');
    if (tab === 'videos') loadFilteredFeed('video');
    if (tab === 'myposts') loadMyPosts('myposts');
    
}

function renderPost(post, container, tabName) {
    const isLiked = post.likes.includes(USER_ID);
    const commentHtml = post.comments.map(c => `
      <div style="margin-left:10px;">
        <b>${c.userId?.name || 'Anonymous'}</b>: ${c.text}
      </div>
    `).join('');

    const el = document.createElement('div');
    el.className = 'post';
    el.innerHTML = `
      <div style="display:flex;align-items:center;gap:10px;">
        <img src="https://cdn-icons-png.flaticon.com/512/847/847969.png" style="width:30px;border-radius:50%;">
        <strong>${post.userId?.name || 'Unknown'}</strong>
      </div>
      <p>${post.content}</p>
      ${post.mediaType === 'image' ? `<img src="${post.mediaUrl}">` : ''}
      ${post.mediaType === 'video' ? `<video controls src="${post.mediaUrl}"></video>` : ''}
      <div class="like-comment">
        <button onclick="toggleLike('${post._id}', '${tabName}')">
          ${isLiked ? '❤️ Liked' : '🤍 Like'} (${post.likes.length})
        </button>
        <button onclick="toggleCommentBox('${post._id}', '${tabName}')">💬 Comment</button>
        
      </div>

      <div id="comments-${tabName}-${post._id}" style="margin-top:10px; display:none;">
        <input type="text" id="comment-input-${tabName}-${post._id}" placeholder="Write a comment..." style="width:80%;">
        <button onclick="submitComment('${post._id}', '${tabName}')">Post</button>
        ${commentHtml}
      </div>
    `;
    container.appendChild(el);
}


function loadFeed() {
  fetch('http://localhost:5000/api/posts')
    .then(res => res.json())
    .then(data => {
      const feed = document.getElementById('feed_home');
      feed.innerHTML = '';
      data.forEach(post => renderPost(post, feed, 'home'));
    });
}


function loadFilteredFeed(type) {
    fetch('http://localhost:5000/api/posts')
        .then(res => res.json())
        .then(data => {
            const filtered = data.filter(post => post.mediaType === type);
            const feed = document.getElementById(`feed_${type}`);
            feed.innerHTML = '';
            const tabName = type === 'image' ? 'images' : 'videos';
            filtered.forEach(post => renderPost(post, feed, tabName));
        });
}


function loadMyPosts() {
  fetch('http://localhost:5000/api/posts')
    .then(res => res.json())
    .then(data => {
      const feed = document.getElementById('feed_myposts');
      feed.innerHTML = '';
      data.forEach(post => {
        if(post.userId.userId === USER_ID) {
          renderPost(post, feed, 'myposts');
        }
      });
    });
}


// Handle post submission (image/video/text)
document.getElementById('postForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    formData.append("userId", String(USER_ID));
    fetch('http://localhost:5000/api/posts', {
        method: 'POST',
        body: formData
    })
    .then(() => {
        this.reset();
        loadFeed();
    });
});




function toggleLike(postId, tab = 'home') {
  fetch('http://localhost:5000/api/posts/like-toggle', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ postId, userId: USER_ID })
  }).then(() => {
    if (tab === 'home') loadFeed();
    else if (tab === 'images') loadFilteredFeed('image');
    else if (tab === 'videos') loadFilteredFeed('video');
    else if (tab === 'myposts') loadMyPosts();
  });
}


function toggleCommentBox(postId, tab = 'home') {
  const box = document.getElementById(`comments-${tab}-${postId}`);
  if (box) {
    box.style.display = (box.style.display === 'none' || box.style.display === '') ? 'block' : 'none';
  } else {
    console.warn(`Comment box not found for postId: ${postId} in tab ${tab}`);
  }
}


window.onload = () => loadFeed(); 

function submitComment(postId, tab = 'home') {
  const input = document.getElementById(`comment-input-${tab}-${postId}`);
  const text = input.value.trim();
  if (!text) return;

  fetch('http://localhost:5000/api/posts/comment', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ postId, userId: USER_ID, text })
  }).then(() => {
    input.value = '';
    if (tab === 'home') loadFeed();
    else if (tab === 'images') loadFilteredFeed('image');
    else if (tab === 'videos') loadFilteredFeed('video');
    else if (tab === 'myposts') loadMyPosts();
  });
}

</script>

<script>
function toggleUserDropdown() {
    const box = document.getElementById('userDropdown');
    box.style.display = (box.style.display === 'none' || box.style.display === '') ? 'block' : 'none';
}

function logout() {
    fetch('logout.php') // will make this next
      .then(() => window.location.href = 'login.php');
}
</script>


</body>
</html>
