#!/bin/bash

echo "📄 Installing PDF Text Extraction Tools\n"

# Check operating system
if [[ "$OSTYPE" == "darwin"* ]]; then
    # macOS
    echo "Detected macOS"
    if command -v brew &> /dev/null; then
        echo "📦 Installing poppler (includes pdftotext) via Homebrew..."
        brew install poppler
    else
        echo "❌ Homebrew not found. Please install Homebrew first:"
        echo "   /bin/bash -c \"\$(curl -fsSL https://raw.githubusercontent.com/Homebrew/install/HEAD/install.sh)\""
    fi

elif [[ "$OSTYPE" == "linux-gnu"* ]]; then
    # Linux
    echo "Detected Linux"
    if command -v apt-get &> /dev/null; then
        echo "📦 Installing poppler-utils via apt..."
        sudo apt-get update
        sudo apt-get install -y poppler-utils
    elif command -v yum &> /dev/null; then
        echo "📦 Installing poppler-utils via yum..."
        sudo yum install -y poppler-utils
    elif command -v dnf &> /dev/null; then
        echo "📦 Installing poppler-utils via dnf..."
        sudo dnf install -y poppler-utils
    else
        echo "❌ Package manager not detected. Please install manually:"
        echo "   Ubuntu/Debian: sudo apt-get install poppler-utils"
        echo "   CentOS/RHEL: sudo yum install poppler-utils"
        echo "   Fedora: sudo dnf install poppler-utils"
    fi

else
    echo "❌ Unsupported operating system: $OSTYPE"
    echo "Please install poppler-utils manually"
fi

echo "\n🧪 Testing pdftotext installation..."
if command -v pdftotext &> /dev/null; then
    echo "✅ pdftotext is now available!"
    pdftotext -v 2>/dev/null || echo "pdftotext version unknown"
else
    echo "❌ pdftotext installation failed or tool not found"
fi

echo "\n💡 Next steps:"
echo "1. Restart your queue worker: php artisan queue:work --queue=document-processing"
echo "2. Upload a PDF file again"
echo "3. Check the document status in the UI"