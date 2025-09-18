const express = require('express');
const multer = require('multer');
const Post = require('../models/Post');
const router = express.Router();
const path = require('path');
const User = require('../models/User');
// Multer for file uploads
const storage = multer.diskStorage({
    destination: function (req, file, cb) {
        cb(null, './uploads');
    },
    filename: function (req, file, cb) {
        cb(null, Date.now() + path.extname(file.originalname));
    }
});
const upload = multer({ storage: storage });

//Get 

router.get('/', async (req, res) => {
  try {
    const posts = await Post.find().sort({ createdAt: -1 });

    const postsWithUser = await Promise.all(posts.map(async post => {
      const user = await User.findOne({ userId: post.userId });

      const postObj = post.toObject();

      // Attach user info
      postObj.userId = {
        userId: post.userId,
        name: user ? user.name : 'Unknown'
      };

      // Attach comment user info
      postObj.comments = await Promise.all(postObj.comments.map(async comment => {
        const commentUser = await User.findOne({ userId: comment.userId });
        return {
          ...comment,
          userId: {
            userId: comment.userId,
            name: commentUser ? commentUser.name : 'Anonymous'
          }
        };
      }));
      return postObj;
    }));

    res.json(postsWithUser);
  } catch (err) {
    console.error('Fetch posts error:', err);
    res.status(500).json({ error: 'Server error' });
  }
});


// POST new post
router.post('/', upload.single('media'), async (req, res) => {
    let mediaUrl = "", mediaType = "";
    if (req.file) {
        mediaUrl = `http://localhost:5000/uploads/${req.file.filename}`;
        const ext = path.extname(req.file.originalname);
        mediaType = ['.mp4', '.webm'].includes(ext) ? 'video' : 'image';
    }

    if(req.body.content){
        const post = new Post({
            userId:req.body.userId,
            content: req.body.content,
            mediaUrl,
            mediaType
        });
    
        await post.save();
        res.json({ success: true });
    }
    else{
        res.status(400).json({ error: 'Title and content are required.' })
    }
});

/* // LIKE post
router.post('/:id/like', async (req, res) => {
    const post = await Post.findById(req.params.id);
    post.likes.push("user"); // Replace with user ID/email from session/token later
    await post.save();
    res.json({ success: true });
}); */

router.post('/like-toggle', async (req, res) => {
    const { postId, userId } = req.body;
    const post = await Post.findById(postId);
    const liked = post.likes.includes(userId);
  
    if (liked) {
      post.likes = post.likes.filter(id => id.toString() !== userId);
    } else {
      post.likes.push(userId);
    }
  
    await post.save();
    res.json({ success: true, liked: !liked, totalLikes: post.likes.length });
  });
  
/* // COMMENT on post
router.post('/:id/comment', async (req, res) => {
    const post = await Post.findById(req.params.id);
    post.comments.push({ text: req.body.text });
    await post.save();
    res.json({ success: true });
}); */

router.post('/comment', async (req, res) => {
    const { postId, userId, text } = req.body;
    const post = await Post.findById(postId);
    post.comments.push({ userId, text });
    await post.save();
    res.json({ success: true });
  });
  

module.exports = router;
