const mongoose = require('mongoose');

const CommentSchema = new mongoose.Schema({
  userId: { type: String }, // ✅ Change to String
  text: String,
  createdAt: { type: Date, default: Date.now }
});

const PostSchema = new mongoose.Schema({
  userId: { type: String }, // ✅ Change to String
  content: String,
  mediaType: String, // 'image' | 'video'
  mediaUrl: String,
  likes: [{ type: String }], // ✅ Change to String
  comments: [CommentSchema],
  createdAt: { type: Date, default: Date.now }
});

module.exports = mongoose.model('Post', PostSchema);
