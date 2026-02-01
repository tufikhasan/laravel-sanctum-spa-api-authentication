import { useState } from "react";
import api from "@/lib/axios";

const App = () => {
  const [formData, setFormData] = useState({
    email: "user@gmail.com",
    password: "password",
  });
  const [isLoading, setIsLoading] = useState(false); 
  const handleSubmit = async (event) => {
    event.preventDefault();
    setIsLoading(true);
    try {
      await api.get('/sanctum/csrf-cookie');
      const response = await api.post("/api/login", formData);
      console.log("Login successful:", response.data);
    } catch (error) {
      console.log("There was an error logging in!", error);
    } finally {
      setIsLoading(false);
    }
  }
  function handleInputChange(event) {
    const { name, value } = event.target;
    setFormData(prev => ({
      ...prev,
      [name]: value
    }));
  }

  const user = async () => {
    try {
      const response = await api.get("/api/user");
      console.log("User data:", response.data);
    } catch (error) {
      console.log("Error fetching user data:", error);
    }
  };
  const logout = async () => {
    try {
      const response = await api.post("/api/logout");
      console.log("Logout successful:", response.data);
    } catch (error) {
      console.log("Error logging out:", error);
    }
  }
  return (
    <>
      <div className="flex justify-center items-center h-screen w-full bg-gray-100">
        <div className="w-full max-w-xs mt-20 shadow-lg p-8 rounded-lg py-8 px-8 flex flex-col bg-white">
          <h1 className="text-2xl font-bold text-center">login</h1>
          <form className="mt-4" onSubmit={handleSubmit}>
            <div className="mb-4">
              <label
                className="block text-gray-700 text-sm font-bold mb-2"
                htmlFor="email"
              >
                Email Address
              </label>
              <input
                className="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                id="email"
                name="email"
                type="email"
                value={formData.email}
                placeholder="Enter your email"
                onChange={handleInputChange}
              />
            </div>
            <div className="mb-6">
              <label
                className="block text-gray-700 text-sm font-bold mb-2"
                htmlFor="password"
              >
                Password
              </label>
              <input
                className="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 mb-3 leading-tight focus:outline-none focus:shadow-outline"
                id="password"
                name="password"
                type="password"
                value={formData.password}
                placeholder="******************"
                onChange={handleInputChange}
              />
            </div>
            <div className="flex items-center justify-between">
              <button disabled={isLoading}
                className="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline"
                type="submit"
              >
                {isLoading ? 'Signing In...' : 'Sign In'}
              </button>
            </div>
          </form>
        </div>
        <div className="absolute top-4 right-4">
          <button
            className="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline"
            onClick={user}
          >
            Get User Info
          </button>
        </div>
        <div className="absolute top-16 right-4">
          <button
            className="bg-red-500 hover:bg-red-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline"
            onClick={logout}
          >
            Logout
          </button>
        </div>
      </div>
    </>
  );
};

export default App;
