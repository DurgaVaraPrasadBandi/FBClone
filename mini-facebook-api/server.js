const express = require('express');
const mongoose = require('mongoose');
const cors = require('cors');
const postRoutes = require('./routes/posts');
const syncRoute = require('./routes/sync');
require('dotenv').config();

const app = express();

// Middleware order matters!
app.use(cors());
app.use(express.json()); // this must come before route usage

// Static folder to serve uploaded files (images/videos)
app.use('/uploads', express.static('./uploads'));

// Route registrations
app.use('/api/posts', postRoutes);
app.use('/api', syncRoute); // sync comes after express.json()

// MongoDB connection
mongoose.connect(process.env.MONGO_URI, {
    useNewUrlParser: true,
    useUnifiedTopology: true
}).then(() => {
    console.log("MongoDB connected");
    app.listen(process.env.PORT, () => {
        console.log(`Server running on http://localhost:${process.env.PORT}`);
    });
}).catch((err) => {
    console.error("MongoDB connection error:", err);
});
                
