const express = require('express');
const router = express.Router();
const User = require('../models/User');

// Sync user from PHP to MongoDB
router.get('/sync-user', async (req, res) => {
    try {
        const { userId, name } = req.query;

        if (!userId || !name) {
            return res.status(400).json({ error: 'Missing userId or name' });
        }

        // Try to update or insert by custom userId (from MySQL)
        const user = await User.findOneAndUpdate(
            { userId: userId }, // NOT _id!
            { name },
            { upsert: true, new: true }
        );

        res.json({ message: 'User synced successfully', user });
    } catch (err) {
        console.error("Sync error:", err);
        res.status(500).json({ error: 'Server error' });
    }
});

module.exports = router;
