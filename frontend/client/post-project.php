<?php include 'includes/header.php'; ?>

    <!-- Main Form Card -->
    <div style="background: white; border-radius: 8px; padding: 25px 30px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #f1f5f9; max-width: 750px;">
        
        <h1 style="margin-top: 0; font-size: 18px; font-weight: 700; color: var(--text-dark); margin-bottom: 5px;">Post a New Project</h1>
        <p style="margin-top: 0; font-size: 13px; color: var(--text-gray); margin-bottom: 25px;">Tell us about your AI project and find the right freelance talent.</p>

        <form action="process-project.php" method="POST" id="FRM-CLIENT-300">
            
            <!-- Row 1: Title and Budget -->
            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 15px;">
                <div>
                    <label style="display: block; margin-bottom: 6px; font-size: 12px; font-weight: 600; color: var(--text-dark);">Project Title *</label>
                    <input type="text" id="INP-CLIENT-301" name="title" placeholder="I" required style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 4px; font-size: 13px; outline: none;">
                </div>
                <div>
                    <label style="display: block; margin-bottom: 6px; font-size: 12px; font-weight: 600; color: var(--text-dark);">Budget (LKR) *</label>
                    <input type="number" id="INP-CLIENT-302" name="budget" placeholder="Enter budget" required style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 4px; font-size: 13px; outline: none;">
                </div>
            </div>

            <!-- Row 2: Category and Deadline -->
            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 15px;">
                <div>
                    <label style="display: block; margin-bottom: 6px; font-size: 12px; font-weight: 600; color: var(--text-dark);">AI Category *</label>
                    <select id="INP-CLIENT-303" name="category" required style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 4px; font-size: 13px; outline: none; background: white; color: #475569;">
                        <option value="">Select AI Category</option>
                        <option value="ML">Machine Learning</option>
                        <option value="DL">Deep Learning</option>
                        <option value="NLP">Natural Language Processing</option>
                        <option value="CV">Computer Vision</option>
                        <option value="GenAI">Generative AI</option>
                    </select>
                </div>
                <div>
                    <label style="display: block; margin-bottom: 6px; font-size: 12px; font-weight: 600; color: var(--text-dark);">Deadline *</label>
                    <input type="date" id="INP-CLIENT-304" name="deadline" required style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 4px; font-size: 13px; outline: none; color: #475569;">
                </div>
            </div>

            <!-- Row 3: Skills -->
            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 6px; font-size: 12px; font-weight: 600; color: var(--text-dark);">Required Skills *</label>
                <input type="text" id="INP-CLIENT-305" name="skills" placeholder="Select required skills" required style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 4px; font-size: 13px; outline: none;">
            </div>

            <!-- Row 4: Description -->
            <div style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 6px; font-size: 12px; font-weight: 600; color: var(--text-dark);">Project Description *</label>
                <textarea id="INP-CLIENT-306" name="description" rows="4" placeholder="Describe your project, goals, and expected deliverables..." required style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 4px; font-size: 13px; outline: none; resize: vertical;"></textarea>
            </div>

            <!-- Buttons -->
            <div style="display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid #f1f5f9; padding-top: 20px;">
                <button type="button" style="background: white; border: 1px solid #cbd5e1; color: var(--text-dark); padding: 6px 16px; border-radius: 4px; cursor: pointer; font-size: 12px; font-weight: 600;">Cancel</button>
                <button type="submit" id="BTN-CLIENT-301" style="background: var(--orange); border: none; color: white; padding: 6px 16px; border-radius: 4px; cursor: pointer; font-size: 12px; font-weight: 600;">Create Project</button>
            </div>

        </form>
    </div>

</main>
</div>
</body>
</html>